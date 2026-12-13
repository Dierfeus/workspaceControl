<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;

class ProblemController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status', 'open');
        $technicianId = $request->query('technician_id');

        $problems = Problem::with(['workplace.room', 'device.category', 'author', 'technician'])
            // Техник видит свои заявки и свободные.
            ->when(! $user->isEngineer(), fn ($query) => $query->where(function ($query) use ($user) {
                $query->whereNull('technician_id')->orWhere('technician_id', $user->id);
            }))
            ->when($status == 'open', fn ($query) => $query->whereIn('status', Problem::OPEN))
            ->when(array_key_exists($status, Problem::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($technicianId && $user->isEngineer(), fn ($query) => $query->where('technician_id', $technicianId))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $technicians = User::technicians();

        return view('problems.index', compact('problems', 'status', 'technicianId', 'technicians'));
    }

    public function create(Request $request)
    {
        $rooms = Room::with('workplaces.computer', 'workplaces.devices.category')->get()->sortBy('name', SORT_NATURAL);
        $selected = $request->query('workplace');

        return view('problems.create', compact('rooms', 'selected'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'workplace_id' => 'required|exists:workplaces,id',
            'device_id' => 'nullable|exists:devices,id',
            'description' => 'required|max:5000',
            'comment' => 'nullable|max:5000',
        ], [
            'workplace_id.required' => 'Выберите рабочее место.',
            'description.required' => 'Опишите проблему.',
        ]);

        // Техник, нашедший неисправность, сразу берёт её в работу.
        $problem = Problem::create([
            'workplace_id' => $data['workplace_id'],
            'device_id' => $data['device_id'] ?? null,
            'author_id' => $user->id,
            'technician_id' => $user->isTechnician() ? $user->id : null,
            'description' => $data['description'],
            'status' => $user->isTechnician() ? 'in_progress' : 'new',
        ]);

        $problem->statusHistories()->create([
            'user_id' => $user->id, 'to_status' => $problem->status, 'note' => 'Заявка создана',
        ]);

        if ($data['comment'] ?? null) {
            $problem->comments()->create(['user_id' => $user->id, 'body' => $data['comment']]);
        }

        return redirect()->route('problems.show', $problem)->with('success', 'Заявка создана.');
    }

    public function show(Request $request, Problem $problem)
    {
        $problem->load(['workplace.room', 'device.category', 'author', 'technician']);

        // Комментарии и смены статуса — одной лентой по времени.
        $timeline = collect();
        foreach ($problem->comments()->with('user')->get() as $comment) {
            $timeline->push(['at' => $comment->created_at, 'user' => $comment->user, 'comment' => $comment, 'history' => null]);
        }
        foreach ($problem->statusHistories()->with('user')->get() as $history) {
            $timeline->push(['at' => $history->created_at, 'user' => $history->user, 'comment' => null, 'history' => $history]);
        }
        $timeline = $timeline->sortBy(fn ($item) => $item['at']->getTimestamp());

        $technicians = User::technicians();
        $canHandle = $problem->canBeHandledBy($request->user());

        return view('problems.show', compact('problem', 'timeline', 'technicians', 'canHandle'));
    }

    public function comment(Request $request, Problem $problem)
    {
        $data = $request->validate(['body' => 'required|max:5000'], [
            'body.required' => 'Введите текст комментария.',
        ]);

        $problem->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        return back()->with('success', 'Комментарий добавлен.');
    }

    public function status(Request $request, Problem $problem)
    {
        $user = $request->user();
        abort_unless($problem->canBeHandledBy($user), 403, 'Эта заявка назначена другому технику.');

        $data = $request->validate([
            'status' => 'required|in:' . implode(',', Problem::allowedStatuses($user)),
            'comment' => 'nullable|max:5000',
        ], [
            'status.required' => 'Выберите статус.',
            'status.in' => 'Этот статус вам недоступен.',
        ]);

        if ($data['status'] == 'assigned' && ! $problem->technician_id) {
            return back()->withErrors(['status' => 'Сначала назначьте технику.']);
        }
        if ($data['status'] == $problem->status && ! ($data['comment'] ?? null)) {
            return back();
        }

        // Техник, взявший свободную заявку, становится ответственным.
        if (! $problem->technician_id && $user->isTechnician()) {
            $problem->technician_id = $user->id;
        }
        $problem->changeStatus($data['status'], $data['comment'] ?? null);

        return back()->with('success', 'Статус обновлён.');
    }

    public function assign(Request $request, Problem $problem)
    {
        $data = $request->validate(['technician_id' => 'nullable|exists:users,id'], [
            'technician_id.exists' => 'Выберите техника из списка.',
        ]);

        $technician = $data['technician_id'] ? User::find($data['technician_id']) : null;

        if ($technician?->id == $problem->technician_id) {
            return back();
        }

        $problem->technician_id = $technician?->id;
        $problem->save();

        if ($technician && $problem->status == 'new') {
            $problem->changeStatus('assigned', 'Назначен техник: ' . $technician->name);
        } elseif (! $technician && $problem->status == 'assigned') {
            $problem->changeStatus('new', 'Техник снят с заявки');
        } else {
            $problem->statusHistories()->create([
                'user_id' => $request->user()->id, 'from_status' => $problem->status, 'to_status' => $problem->status,
                'note' => $technician ? 'Переназначена технику: ' . $technician->name : 'Техник снят с заявки',
            ]);
        }

        return back()->with('success', $technician ? 'Назначен техник: ' . $technician->name . '.' : 'Техник снят.');
    }
}
