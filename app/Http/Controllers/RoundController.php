<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Room;
use App\Models\Round;
use App\Models\User;
use App\Models\Workplace;
use App\Models\WorkplaceCheck;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Role;
use Illuminate\Validation\Rule;

class RoundController extends Controller
{
    /** График на день: у инженера — все техники, у техника — только его обходы и задачи. */
    public function index(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date']], ['date.date' => 'Укажите дату в правильном формате.']);

        $user = $request->user();
        $date = Carbon::parse($request->query('date', today()))->startOfDay();

        if ($user->hasRole('engineer')) {
            $rounds = Round::attachStats(
                Round::with('rooms')->whereDate('date', $date)->where('status', '!=', 'cancelled')->orderBy('id')->get()
            );

            $technicians = User::withRole('technician')
                ->orWhereIn('id', Round::whereDate('date', $date)->select('technician_id'))
                ->orderBy('name')->get();

            $unassigned = Problem::where('status', 'new')->whereNull('technician_id');

            return view('rounds.index', [
                'date' => $date,
                'technicians' => $technicians,
                'rounds' => $rounds->groupBy('technician_id'),
                'progress' => [
                    'rounds' => $rounds->count(),
                    'rounds_done' => $rounds->where('status', 'completed')->count(),
                    'workplaces' => $rounds->sum('workplaces_total'),
                    'checked' => $rounds->sum('checked_total'),
                ],
                'newCount' => Problem::where('status', 'new')->count(),
                'openCount' => Problem::open()->count(),
                'unassignedCount' => (clone $unassigned)->count(),
                'unassigned' => $unassigned->with(['workplace.room', 'device.category'])->oldest('id')->limit(10)->get(),
            ]);
        }

        $rounds = Round::attachStats(
            Round::with('rooms')->where('technician_id', $user->id)->whereDate('date', $date)
                ->where('status', '!=', 'cancelled')->orderBy('id')->get()
        );

        $tasks = Problem::visibleTo($user)->open()
            ->with(['workplace.room', 'device.category', 'technician'])
            ->orderByRaw('technician_id is null')->latest('id')->get();

        return view('rounds.index', [
            'date' => $date,
            'rounds' => $rounds,
            'tasks' => $tasks,
            'myOpen' => $tasks->where('technician_id', $user->id)->count(),
        ]);
    }

    /** История обходов (и выполненных заявок): у техника своя, у инженера общая. */
    public function history(Request $request)
    {
        $user = $request->user();
        $engineer = $user->hasRole('engineer');

        $request->validate([
            'technician_id' => ['nullable', 'integer'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
        ], [
            'from.date' => 'Дата «с» указана неверно.',
            'to.date' => 'Дата «по» указана неверно.',
        ]);
        $technicianId = $engineer ? $request->integer('technician_id') : $user->id;

        $rounds = Round::with(['technician', 'rooms'])
            ->when($technicianId, fn ($q) => $q->where('technician_id', $technicianId))
            ->when($request->query('from'), fn ($q, $from) => $q->whereDate('date', '>=', $from))
            ->when($request->query('to'), fn ($q, $to) => $q->whereDate('date', '<=', $to))
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(20)->withQueryString();
        Round::attachStats($rounds->getCollection());

        $solved = Problem::whereIn('status', ['resolved', 'closed'])
            ->when($technicianId, fn ($q) => $q->where('technician_id', $technicianId))
            ->with(['workplace.room', 'device.category', 'technician'])
            ->latest('resolved_at')->limit(15)->get();

        return view('rounds.history', [
            'rounds' => $rounds,
            'solved' => $solved,
            'technicians' => $engineer ? User::withRole('technician')->orderBy('name')->get() : collect(),
            'technicianId' => $technicianId,
        ]);
    }

    public function create(Request $request)
    {
        $round = new Round([
            'date' => Carbon::parse($request->query('date', today())),
            'technician_id' => $request->integer('technician_id') ?: null,
        ]);

        return view('rounds.form', $this->formData($round, collect()));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($error = $this->duplicates($data, null)) {
            return back()->withInput()->withErrors(['rooms' => $error]);
        }

        $round = DB::transaction(function () use ($data, $request) {
            $round = Round::create([
                'technician_id' => $data['technician_id'],
                'date' => Carbon::parse($data['date'])->toDateString(),
                'comment' => $data['comment'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $round->rooms()->sync($data['rooms']);
            $round->log($this->describe($round->fresh('technician', 'rooms'), 'Обход назначен'), $request->user());

            return $round;
        });

        return redirect()->route('rounds.show', $round)->with('success', 'Обход назначен.');
    }

    public function edit(Round $round)
    {
        abort_unless($round->isEditable(), 403, 'Этот обход изменить нельзя.');
        $round->load('rooms');

        return view('rounds.form', $this->formData($round, $round->rooms));
    }

    public function update(Request $request, Round $round)
    {
        abort_unless($round->isEditable(), 403, 'Этот обход изменить нельзя.');
        $data = $this->validated($request);

        if ($error = $this->duplicates($data, $round->id)) {
            return back()->withInput()->withErrors(['rooms' => $error]);
        }

        DB::transaction(function () use ($round, $data, $request) {
            $before = $this->describe($round->load('technician', 'rooms'), '');

            $round->update([
                'technician_id' => $data['technician_id'],
                'date' => Carbon::parse($data['date'])->toDateString(),
                'comment' => $data['comment'] ?? null,
            ]);
            $round->rooms()->sync($data['rooms']);

            $after = $this->describe($round->fresh('technician', 'rooms'), '');
            if ($before !== $after) {
                $round->log("Назначение изменено.\nБыло: {$before}\nСтало: {$after}", $request->user());
            }
        });

        return redirect()->route('rounds.show', $round)->with('success', 'Назначение сохранено.');
    }

    public function cancel(Request $request, Round $round)
    {
        abort_unless($round->isEditable(), 403, 'Этот обход отменить нельзя.');

        $round->update(['status' => 'cancelled']);
        $round->log('Обход отменён.', $request->user());

        return redirect()->route('rounds.index', ['date' => $round->date->toDateString()])->with('success', 'Обход отменён.');
    }

    /** Выполнение обхода: список рабочих мест по аудиториям. */
    public function show(Request $request, Round $round)
    {
        $user = $request->user();
        $this->authorizeRound($round);

        $round->load(['technician', 'rooms.workplaces.computer', 'rooms.workplaces.devices.category']);
        Round::attachStats(new \Illuminate\Database\Eloquent\Collection([$round]));

        $workplaceIds = $round->rooms->flatMap->workplaces->pluck('id');

        return view('rounds.show', [
            'round' => $round,
            'rooms' => $round->rooms->sortBy('name', SORT_NATURAL),
            'checks' => $round->checks()->get()->keyBy('workplace_id'),
            'problems' => Problem::open()->whereIn('workplace_id', $workplaceIds)
                ->with(['device.category', 'author', 'technician'])->oldest('id')->get()->groupBy('workplace_id'),
            'events' => $user->hasRole('engineer')
                ? $round->events()->with('user')->latest('id')->get() : collect(),
            'editable' => $round->isEditable(),
        ]);
    }

    public function start(Request $request, Round $round)
    {
        $this->authorizeRound($round);
        abort_unless($round->status === 'planned', 403);

        $this->begin($round, $request->user());

        return back()->with('success', 'Обход начат.');
    }

    public function finish(Request $request, Round $round)
    {
        $this->authorizeRound($round);
        abort_unless($round->isEditable(), 403);

        DB::transaction(function () use ($round, $request) {
            $checked = $round->checks()->count();
            $total = Workplace::whereIn('room_id', $round->rooms()->select('rooms.id'))->count();

            $round->update([
                'status' => 'completed',
                'started_at' => $round->started_at ?? now(),
                'finished_at' => now(),
            ]);
            $round->log("Обход завершён. Проверено рабочих мест: {$checked} из {$total}.", $request->user());
        });

        return back()->with('success', 'Обход завершён.');
    }

    /** Возобновить завершенный обход, если проверка не закончена. */
    public function reopen(Request $request, Round $round)
    {
        $this->authorizeRound($round);
        abort_unless($round->status === 'completed', 403);

        $round->update(['status' => 'in_progress', 'finished_at' => null]);
        $round->log('Обход возобновлён.', $request->user());

        return back()->with('success', 'Обход возобновлён.');
    }

    /** Отметка рабочего места: ok — проверено, fault — неисправность (создает заявку), reset — снять отметку. */
    public function check(Request $request, Round $round, Workplace $workplace)
    {
        $user = $request->user();
        $this->authorizeRound($round);
        abort_unless($round->isEditable(), 403, 'Обход завершён или отменён.');
        abort_unless($round->rooms()->whereKey($workplace->room_id)->exists(), 404);

        $data = $request->validate([
            'result' => ['required', Rule::in(['ok', 'fault', 'reset'])],
            'comment' => ['nullable', 'string', 'max:5000'],
            'description' => ['required_if:result,fault', 'nullable', 'string', 'max:5000'],
            'device_id' => ['nullable', 'integer', Rule::exists('devices', 'id')->where('workplace_id', $workplace->id)],
        ], [
            'result.required' => 'Выберите результат проверки.',
            'result.in' => 'Неверный результат проверки.',
            'description.required_if' => 'Опишите неисправность.',
            'description.max' => 'Описание слишком длинное (не более 5000 символов).',
        ]);

        DB::transaction(function () use ($round, $workplace, $data, $user) {
            if ($round->status === 'planned') {
                $this->begin($round, $user);
            }

            if ($data['result'] === 'reset') {
                WorkplaceCheck::where(['round_id' => $round->id, 'workplace_id' => $workplace->id])->delete();

                return;
            }

            WorkplaceCheck::updateOrCreate(
                ['round_id' => $round->id, 'workplace_id' => $workplace->id],
                ['user_id' => $user->id, 'result' => $data['result'], 'comment' => $data['comment'] ?? null, 'checked_at' => now()]
            );

            if ($data['result'] === 'fault') {
                $problem = Problem::create([
                    'workplace_id' => $workplace->id,
                    'device_id' => $data['device_id'] ?? null,
                    'author_id' => $user->id,
                    'technician_id' => $user->id,
                    'round_id' => $round->id,
                    'description' => $data['description'],
                    'status' => 'in_progress',
                    'source' => 'round',
                ]);
                $problem->statusHistories()->create([
                    'user_id' => $user->id, 'to_status' => 'in_progress', 'note' => 'Обнаружено во время обхода',
                ]);
                if (filled($data['comment'] ?? null)) {
                    $problem->comments()->create(['user_id' => $user->id, 'body' => $data['comment']]);
                }
            }
        });

        return back()->with('success', 'Отметка сохранена.');
    }

    private function begin(Round $round, User $user): void
    {
        $round->update(['status' => 'in_progress', 'started_at' => now()]);
        $round->log('Обход начат.', $user);
    }

    private function authorizeRound(Round $round): void
    {
        $user = auth()->user();

        abort_unless(
            $user->hasRole('engineer')
                || ($user->hasRole('technician') && $round->technician_id === $user->id),
            403,
            'Этот обход вам не назначен.'
        );
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'technician_id' => ['required', Rule::exists('users', 'id')->where('role_id', Role::idOf('technician'))],
            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*' => ['integer', 'exists:rooms,id'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'date.required' => 'Укажите дату обхода.',
            'date.date' => 'Дата указана неверно.',
            'technician_id.required' => 'Выберите техника.',
            'technician_id.exists' => 'Выберите техника из списка.',
            'rooms.required' => 'Выберите хотя бы одну аудиторию.',
            'rooms.min' => 'Выберите хотя бы одну аудиторию.',
            'comment.max' => 'Комментарий слишком длинный (не более 2000 символов).',
        ]);
    }

    /** Защита от дублей: один техник не получает ту же аудиторию дважды на одну дату. */
    private function duplicates(array $data, ?int $ignoreRoundId): ?string
    {
        $names = Room::whereIn('id', $data['rooms'])
            ->whereIn('id', DB::table('round_rooms')
                ->join('rounds', 'rounds.id', '=', 'round_rooms.round_id')
                ->where('rounds.technician_id', $data['technician_id'])
                ->whereDate('rounds.date', Carbon::parse($data['date'])->toDateString())
                ->where('rounds.status', '!=', 'cancelled')
                ->when($ignoreRoundId, fn ($q) => $q->where('rounds.id', '!=', $ignoreRoundId))
                ->select('round_rooms.room_id'))
            ->pluck('name');

        return $names->isEmpty()
            ? null
            : 'Уже назначены этому технику на эту дату: ' . $names->sortBy(fn ($n) => $n, SORT_NATURAL)->implode(', ') . '.';
    }

    private function describe(Round $round, string $prefix): string
    {
        $rooms = $round->rooms->pluck('name')->sortBy(fn ($n) => $n, SORT_NATURAL)->implode(', ');
        $text = "{$round->date->format('d.m.Y')}, техник {$round->technician?->name}, аудитории: {$rooms}";

        return $prefix === '' ? $text : "{$prefix}: {$text}.";
    }

    private function formData(Round $round, $selectedRooms): array
    {
        return [
            'round' => $round,
            'technicians' => User::withRole('technician')->orderBy('name')->get(),
            'rooms' => Room::withCount('workplaces')->get()->sortBy('name', SORT_NATURAL),
            'selectedRooms' => collect(old('rooms', $selectedRooms->pluck('id')->all())),
        ];
    }
}
