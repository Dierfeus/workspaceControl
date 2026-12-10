<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\User;
use App\Models\Workplace;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Role;
use Illuminate\Validation\Rule;

class ProblemController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = (string) $request->query('status', 'open');
        $technicianId = $request->integer('technician_id');

        $problems = Problem::visibleTo($user)
            ->with(['workplace.room', 'device.category', 'author', 'technician'])
            ->when($filter === 'open', fn ($query) => $query->open())
            ->when(array_key_exists($filter, Problem::STATUSES), fn ($query) => $query->where('status', $filter))
            ->when($technicianId && auth()->user()->hasRole('engineer'), fn ($query) => $query->where('technician_id', $technicianId))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('problems.index', [
            'problems' => $problems,
            'filter' => $filter,
            'technicianId' => $technicianId,
            'technicians' => $this->technicians(),
        ]);
    }

    public function create(Request $request)
    {
        $rooms = Access::rooms($request->user())
            ->with('workplaces.computer', 'workplaces.devices.category')
            ->get()
            ->sortBy('name', SORT_NATURAL);

        $selected = Workplace::find($request->integer('workplace'));
        if ($selected && ! $rooms->contains('id', $selected->room_id)) {
            $selected = null;
        }

        return view('problems.create', compact('rooms', 'selected'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'workplace_id' => ['required', 'integer', 'exists:workplaces,id'],
            'device_id' => [
                'nullable', 'integer',
                Rule::exists('devices', 'id')->where('workplace_id', $request->input('workplace_id')),
            ],
            'description' => ['required', 'string', 'max:5000'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ], [
            'workplace_id.required' => 'Выберите рабочее место.',
            'workplace_id.exists' => 'Рабочее место не найдено.',
            'description.required' => 'Опишите проблему.',
            'description.max' => 'Описание слишком длинное (не более 5000 символов).',
            'device_id.exists' => 'Выбранное устройство не относится к этому рабочему месту.',
        ]);

        $workplace = Workplace::findOrFail($data['workplace_id']);
        abort_unless(Access::canSeeRoom($user, $workplace->room_id), 403, 'Эта аудитория вам недоступна.');

        $role = $user->role->code;

        $problem = DB::transaction(function () use ($data, $user, $role) {
            $problem = Problem::create([
                'workplace_id' => $data['workplace_id'],
                'device_id' => $data['device_id'] ?? null,
                'author_id' => $user->id,
                // Техник, нашедший неисправность сам, сразу берет ее в работу.
                'technician_id' => $role === 'technician' ? $user->id : null,
                'description' => $data['description'],
                'status' => $role === 'technician' ? 'in_progress' : 'new',
                'source' => match ($role) {
                    'teacher' => 'teacher',
                    'technician' => 'round',
                    default => 'engineer',
                },
            ]);

            $problem->statusHistories()->create([
                'user_id' => $user->id, 'from_status' => null, 'to_status' => $problem->status, 'note' => 'Заявка создана',
            ]);

            if (filled($data['comment'] ?? null)) {
                $problem->comments()->create(['user_id' => $user->id, 'body' => $data['comment']]);
            }

            return $problem;
        });

        return redirect()->route('problems.show', $problem)->with('success', 'Заявка отправлена.');
    }

    public function show(Request $request, Problem $problem)
    {
        $user = $request->user();
        $this->authorizeView($problem);

        // Автор открыл заявку — изменения статуса больше не считаются непросмотренными.
        if ($problem->author_id === $user->id) {
            DB::table('problems')->where('id', $problem->id)->update(['author_seen_at' => now()]);
        }

        $problem->load(['workplace.room', 'device.category', 'author', 'technician']);

        $timeline = $problem->comments()->with('user')->get()
            ->map(fn ($c) => ['at' => $c->created_at, 'user' => $c->user, 'comment' => $c->body, 'history' => null])
            ->concat($problem->statusHistories()->with('user')->get()
                ->map(fn ($h) => ['at' => $h->created_at, 'user' => $h->user, 'comment' => null, 'history' => $h]))
            ->sortBy(fn ($item) => $item['at']->getTimestamp())
            ->values();

        return view('problems.show', [
            'problem' => $problem,
            'timeline' => $timeline,
            'technicians' => auth()->user()->hasRole('engineer') ? $this->technicians() : collect(),
            'canHandle' => $problem->canBeHandledBy($user),
            'canComment' => $problem->isOpen() || $problem->status === 'resolved' || ! $user->hasRole('teacher'),
        ]);
    }

    public function comment(Request $request, Problem $problem)
    {
        $user = $request->user();
        $this->authorizeView($problem);
        abort_if($user->hasRole('teacher') && $problem->status === 'closed', 403, 'Заявка закрыта.');

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], [
            'body.required' => 'Введите текст комментария.',
            'body.max' => 'Комментарий слишком длинный (не более 5000 символов).',
        ]);
        $problem->comments()->create(['user_id' => $user->id, 'body' => $data['body']]);
        $problem->touch();

        return back()->with('success', 'Комментарий добавлен.');
    }

    public function status(Request $request, Problem $problem)
    {
        $user = $request->user();
        $problem->load('workplace');
        abort_unless($problem->canBeHandledBy($user), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(Problem::allowedStatuses($user))],
            'comment' => ['nullable', 'string', 'max:5000'],
        ], [
            'status.required' => 'Выберите статус.',
            'status.in' => 'Этот статус вам недоступен.',
            'comment.max' => 'Комментарий слишком длинный (не более 5000 символов).',
        ]);

        if ($data['status'] === 'assigned' && ! $problem->technician_id) {
            return back()->withErrors(['status' => 'Сначала назначьте технику.']);
        }
        if ($data['status'] === $problem->status && blank($data['comment'] ?? null)) {
            return back();
        }

        DB::transaction(function () use ($problem, $data, $user) {
            // Техник, берущий свободную заявку, становится ответственным.
            if (! $problem->technician_id && $user->hasRole('technician')) {
                $problem->technician_id = $user->id;
            }
            $problem->changeStatus($data['status'], $user, $data['comment'] ?? null);
        });

        return back()->with('success', 'Статус обновлён.');
    }

    public function assign(Request $request, Problem $problem)
    {
        $data = $request->validate([
            'technician_id' => ['nullable', Rule::exists('users', 'id')->where('role_id', Role::idOf('technician'))],
        ], [
            'technician_id.exists' => 'Выберите техника из списка.',
        ]);

        $technician = filled($data['technician_id'] ?? null) ? User::findOrFail($data['technician_id']) : null;

        if ($technician?->id !== $problem->technician_id) {
            $problem->assign($technician, $request->user());
        }

        return back()->with('success', $technician ? "Назначен техник: {$technician->name}." : 'Техник снят.');
    }

    private function authorizeView(Problem $problem): void
    {
        abort_unless(
            Problem::visibleTo(auth()->user())->whereKey($problem->id)->exists(),
            403,
            'Эта заявка вам недоступна.'
        );
    }

    private function technicians()
    {
        return User::role('technician')->orderBy('name')->get();
    }
}
