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

class RoundController extends Controller
{
    /** График на день: у инженера все техники, у техника только его обходы и задачи. */
    public function index(Request $request)
    {
        $request->validate(['date' => 'nullable|date'], ['date.date' => 'Дата указана неверно.']);

        $user = $request->user();
        $date = Carbon::parse($request->query('date', today()));

        $rounds = Round::with(['rooms', 'technician'])
            ->whereDate('date', $date)
            ->where('status', '!=', 'cancelled')
            ->orderBy('id')
            ->get();

        if ($user->isTechnician()) {
            $rounds = $rounds->where('technician_id', $user->id);

            // Свои нерешённые заявки и свободные.
            $tasks = Problem::with(['workplace.room', 'technician'])
                ->whereIn('status', Problem::OPEN)
                ->where(function ($query) use ($user) {
                    $query->whereNull('technician_id')->orWhere('technician_id', $user->id);
                })
                ->latest('id')->get();

            return view('rounds.index', compact('date', 'rounds', 'tasks'));
        }

        // Итоги дня для инженера
        $checked = 0;
        $total = 0;
        foreach ($rounds as $round) {
            $checked += $round->checked();
            $total += $round->total();
        }

        $technicians = User::technicians();
        $newCount = Problem::where('status', 'new')->count();
        $openCount = Problem::whereIn('status', Problem::OPEN)->count();
        $unassigned = Problem::with('workplace.room')->where('status', 'new')->whereNull('technician_id')->oldest('id')->limit(10)->get();

        return view('rounds.index', compact('date', 'rounds', 'technicians', 'checked', 'total', 'newCount', 'openCount', 'unassigned'));
    }

    /** История обходов и решённых заявок: у техника своя, у инженера общая. */
    public function history(Request $request)
    {
        $user = $request->user();

        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date'], [
            'from.date' => 'Дата «с» указана неверно.',
            'to.date' => 'Дата «по» указана неверно.',
        ]);

        $technicianId = $user->isEngineer() ? $request->query('technician_id') : $user->id;

        $rounds = Round::with(['technician', 'rooms'])
            ->when($technicianId, fn ($query) => $query->where('technician_id', $technicianId))
            ->when($request->query('from'), fn ($query, $from) => $query->whereDate('date', '>=', $from))
            ->when($request->query('to'), fn ($query, $to) => $query->whereDate('date', '<=', $to))
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $solved = Problem::with(['workplace.room', 'technician'])
            ->whereIn('status', ['resolved', 'closed'])
            ->when($technicianId, fn ($query) => $query->where('technician_id', $technicianId))
            ->latest('resolved_at')->limit(15)->get();

        $technicians = User::technicians();

        return view('rounds.history', compact('rounds', 'solved', 'technicians', 'technicianId'));
    }

    public function create(Request $request)
    {
        $round = new Round([
            'date' => Carbon::parse($request->query('date', today())),
            'technician_id' => $request->query('technician_id'),
        ]);

        return view('rounds.form', $this->formData($round));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($error = $this->busyRooms($data, 0)) {
            return back()->withInput()->withErrors(['rooms' => $error]);
        }

        $round = Round::create([
            'technician_id' => $data['technician_id'],
            'date' => $data['date'],
            'comment' => $data['comment'] ?? null,
            'created_by' => $request->user()->id,
        ]);
        $round->rooms()->sync($data['rooms']);
        $round->load('rooms', 'technician');
        $round->log('Обход назначен: ' . $this->describe($round));

        return redirect()->route('rounds.show', $round)->with('success', 'Обход назначен.');
    }

    public function edit(Round $round)
    {
        abort_unless($round->isEditable(), 403, 'Этот обход изменить нельзя.');

        return view('rounds.form', $this->formData($round));
    }

    public function update(Request $request, Round $round)
    {
        abort_unless($round->isEditable(), 403, 'Этот обход изменить нельзя.');
        $data = $this->validated($request);

        if ($error = $this->busyRooms($data, $round->id)) {
            return back()->withInput()->withErrors(['rooms' => $error]);
        }

        $before = $this->describe($round->load('rooms', 'technician'));

        $round->update([
            'technician_id' => $data['technician_id'],
            'date' => $data['date'],
            'comment' => $data['comment'] ?? null,
        ]);
        $round->rooms()->sync($data['rooms']);
        $round->load('rooms', 'technician');

        $after = $this->describe($round);
        if ($before != $after) {
            $round->log("Назначение изменено.\nБыло: " . $before . "\nСтало: " . $after);
        }

        return redirect()->route('rounds.show', $round)->with('success', 'Назначение сохранено.');
    }

    public function cancel(Round $round)
    {
        abort_unless($round->isEditable(), 403, 'Этот обход отменить нельзя.');

        $round->update(['status' => 'cancelled']);
        $round->log('Обход отменён.');

        return redirect()->route('rounds.index', ['date' => $round->date->toDateString()])->with('success', 'Обход отменён.');
    }

    /** Выполнение обхода: рабочие места по аудиториям. */
    public function show(Request $request, Round $round)
    {
        $this->checkOwner($round);

        $round->load(['technician', 'rooms.workplaces.computer', 'rooms.workplaces.devices.category']);

        $rooms = $round->rooms->sortBy('name', SORT_NATURAL);
        $checks = $round->checks->keyBy('workplace_id');
        $problems = $round->openProblems()->with(['device.category', 'author', 'technician'])->get()->groupBy('workplace_id');
        $events = $request->user()->isEngineer() ? $round->events()->with('user')->latest('id')->get() : collect();

        return view('rounds.show', compact('round', 'rooms', 'checks', 'problems', 'events'));
    }

    public function start(Round $round)
    {
        $this->checkOwner($round);
        abort_unless($round->status == 'planned', 403);

        $round->update(['status' => 'in_progress', 'started_at' => now()]);
        $round->log('Обход начат.');

        return back()->with('success', 'Обход начат.');
    }

    public function finish(Round $round)
    {
        $this->checkOwner($round);
        abort_unless($round->isEditable(), 403);

        $round->update([
            'status' => 'completed',
            'started_at' => $round->started_at ?? now(),
            'finished_at' => now(),
        ]);
        $round->log('Обход завершён. Проверено рабочих мест: ' . $round->checked() . ' из ' . $round->total() . '.');

        return back()->with('success', 'Обход завершён.');
    }

    /** Возобновить завершённый обход, если проверка не закончена. */
    public function reopen(Round $round)
    {
        $this->checkOwner($round);
        abort_unless($round->status == 'completed', 403);

        $round->update(['status' => 'in_progress', 'finished_at' => null]);
        $round->log('Обход возобновлён.');

        return back()->with('success', 'Обход возобновлён.');
    }

    /** Отметка рабочего места: ok — проверено, fault — неисправность (создаёт заявку), reset — снять отметку. */
    public function check(Request $request, Round $round, Workplace $workplace)
    {
        $user = $request->user();
        $this->checkOwner($round);
        abort_unless($round->isEditable(), 403, 'Обход завершён или отменён.');
        abort_unless($round->rooms->contains('id', $workplace->room_id), 404);

        $data = $request->validate([
            'result' => 'required|in:ok,fault,reset',
            'device_id' => 'nullable|exists:devices,id',
            'description' => 'required_if:result,fault|nullable|max:5000',
            'comment' => 'nullable|max:5000',
        ], [
            'result.required' => 'Выберите результат проверки.',
            'description.required_if' => 'Опишите неисправность.',
        ]);

        // Первая отметка начинает обход.
        if ($round->status == 'planned') {
            $round->update(['status' => 'in_progress', 'started_at' => now()]);
            $round->log('Обход начат.');
        }

        if ($data['result'] == 'reset') {
            WorkplaceCheck::where('round_id', $round->id)->where('workplace_id', $workplace->id)->delete();

            return back()->with('success', 'Отметка снята.');
        }

        WorkplaceCheck::updateOrCreate(
            ['round_id' => $round->id, 'workplace_id' => $workplace->id],
            ['user_id' => $user->id, 'result' => $data['result'], 'comment' => $data['comment'] ?? null, 'checked_at' => now()]
        );

        // Неисправность превращается в заявку в работе у этого техника.
        if ($data['result'] == 'fault') {
            $problem = Problem::create([
                'workplace_id' => $workplace->id,
                'device_id' => $data['device_id'] ?? null,
                'author_id' => $user->id,
                'technician_id' => $user->id,
                'round_id' => $round->id,
                'description' => $data['description'],
                'status' => 'in_progress',
            ]);
            $problem->statusHistories()->create([
                'user_id' => $user->id, 'to_status' => 'in_progress', 'note' => 'Найдено во время обхода',
            ]);
        }

        return back()->with('success', 'Отметка сохранена.');
    }

    /** Обход доступен инженеру и своему технику. */
    private function checkOwner(Round $round): void
    {
        $user = auth()->user();

        abort_unless($user->isEngineer() || $round->technician_id == $user->id, 403, 'Этот обход вам не назначен.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => 'required|date',
            'technician_id' => 'required|exists:users,id',
            'rooms' => 'required|array|min:1',
            'rooms.*' => 'exists:rooms,id',
            'comment' => 'nullable|max:2000',
        ], [
            'date.required' => 'Укажите дату обхода.',
            'technician_id.required' => 'Выберите техника.',
            'rooms.required' => 'Выберите хотя бы одну аудиторию.',
            'rooms.min' => 'Выберите хотя бы одну аудиторию.',
        ]);
    }

    /** Защита от дублей: один техник не получает ту же аудиторию дважды на одну дату. */
    private function busyRooms(array $data, int $ignoreId): ?string
    {
        $busy = Room::whereIn('id', $data['rooms'])
            ->whereHas('rounds', fn ($query) => $query
                ->where('technician_id', $data['technician_id'])
                ->whereDate('date', $data['date'])
                ->where('status', '!=', 'cancelled')
                ->where('rounds.id', '!=', $ignoreId))
            ->pluck('name');

        if ($busy->isEmpty()) {
            return null;
        }

        return 'Уже назначены этому технику на эту дату: ' . $busy->sort(SORT_NATURAL)->implode(', ') . '.';
    }

    private function describe(Round $round): string
    {
        return $round->date->format('d.m.Y') . ', техник ' . $round->technician->name . ', аудитории: ' . $round->roomNames();
    }

    private function formData(Round $round): array
    {
        return [
            'round' => $round,
            'technicians' => User::technicians(),
            'rooms' => Room::withCount('workplaces')->get()->sortBy('name', SORT_NATURAL),
            'selectedRooms' => collect(old('rooms', $round->exists ? $round->rooms()->pluck('rooms.id')->all() : [])),
        ];
    }
}
