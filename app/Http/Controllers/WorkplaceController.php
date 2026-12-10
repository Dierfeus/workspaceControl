<?php

namespace App\Http\Controllers;

use App\Models\DeviceCategory;
use App\Models\Problem;
use App\Models\Room;
use App\Models\Workplace;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkplaceController extends Controller
{
    public function index(Request $request)
    {
        $roomId = $request->integer('room_id');
        $search = trim((string) $request->query('q'));

        $workplaces = Workplace::with(['room', 'computer'])
            ->when($roomId, fn ($query) => $query->where('room_id', $roomId))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('computer', fn ($computer) => $computer
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('inventory_number', 'like', "%{$search}%"))))
            ->get()
            ->sortBy('name', SORT_NATURAL)
            ->sortBy(fn ($workplace) => $workplace->room->name, SORT_NATURAL);

        return view('workplaces.index', [
            'workplaces' => $workplaces,
            'rooms' => $this->rooms(),
            'roomId' => $roomId,
            'search' => $search,
        ]);
    }

    public function create(Request $request)
    {
        $rooms = $this->rooms();

        if ($rooms->isEmpty()) {
            return redirect()->route('rooms.create')->with('error', 'Сначала добавьте аудиторию.');
        }

        $workplace = new Workplace(['room_id' => $request->integer('room_id') ?: null]);

        return view('workplaces.form', compact('workplace', 'rooms'));
    }

    public function store(Request $request)
    {
        $workplace = $this->save($request, new Workplace());

        return redirect()->route('workplaces.show', $workplace)->with('success', 'Рабочее место добавлено.');
    }

    public function show(Workplace $workplace)
    {
        $user = auth()->user();

        // Преподаватель и техник видят только карточку (без правки) и только доступные им аудитории.
        if (! auth()->user()->hasRole('engineer')) {
            abort_unless(Access::canSeeRoom($user, $workplace->room_id), 403, 'Эта аудитория вам недоступна.');

            return view('workplaces.card', [
                'workplace' => $workplace->load(['room', 'computer', 'devices.category']),
                'problems' => Problem::visibleTo($user)->where('workplace_id', $workplace->id)
                    ->with(['device.category', 'technician'])->latest('id')->get(),
            ]);
        }

        $problems = $workplace->problems()->with(['device.category', 'author', 'technician'])->latest('id')->get();
        $workplace->load(['room', 'computer', 'devices.category']);
        $histories = $workplace->histories()->with('user')->latest('id')->get();

        [$peripherals, $extraDevices] = $workplace->devices
            ->sortBy('device_category_id')
            ->partition(fn ($device) => $device->category->is_required);

        $missing = DeviceCategory::where('is_required', true)
            ->whereNotIn('id', $peripherals->pluck('device_category_id'))
            ->orderBy('id')
            ->get();

        return view('workplaces.show', compact('workplace', 'peripherals', 'extraDevices', 'missing', 'histories', 'problems'));
    }

    public function edit(Workplace $workplace)
    {
        $workplace->load('computer');
        $rooms = $this->rooms();

        return view('workplaces.form', compact('workplace', 'rooms'));
    }

    public function update(Request $request, Workplace $workplace)
    {
        $this->save($request, $workplace);

        return redirect()->route('workplaces.show', $workplace)->with('success', 'Изменения сохранены.');
    }

    public function destroy(Workplace $workplace)
    {
        $roomId = $workplace->room_id;
        $workplace->delete();

        return redirect()->route('rooms.show', $roomId)->with('success', 'Рабочее место удалено.');
    }

    private function save(Request $request, Workplace $workplace): Workplace
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('workplaces', 'name')
                    ->where('room_id', $request->input('room_id'))
                    ->ignore($workplace->id),
            ],
            'inventoried_at' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:5000'],
            'computer.name' => ['nullable', 'string', 'max:255'],
            'computer.inventory_number' => ['nullable', 'string', 'max:255'],
            'computer.manufacturer' => ['nullable', 'string', 'max:255'],
            'computer.model' => ['nullable', 'string', 'max:255'],
            'computer.motherboard' => ['nullable', 'string', 'max:255'],
            'computer.cpu' => ['nullable', 'string', 'max:255'],
            'computer.ram_gb' => ['nullable', 'integer', 'min:1', 'max:4096'],
            'computer.ram_modules' => ['nullable', 'string', 'max:5000'],
            'computer.gpu' => ['nullable', 'string', 'max:255'],
            'computer.storage' => ['nullable', 'string', 'max:5000'],
            'computer.os' => ['nullable', 'string', 'max:255'],
        ], [
            'room_id.required' => 'Выберите аудиторию.',
            'room_id.exists' => 'Такой аудитории нет.',
            'name.required' => 'Введите название рабочего места.',
            'name.max' => 'Название слишком длинное (не более 255 символов).',
            'name.unique' => 'В этой аудитории уже есть рабочее место с таким названием.',
            'inventoried_at.date' => 'Дата инвентаризации указана неверно.',
            'inventoried_at.before_or_equal' => 'Дата инвентаризации не может быть в будущем.',
            'computer.ram_gb.integer' => 'Оперативная память должна быть целым числом гигабайт.',
            'computer.ram_gb.min' => 'Оперативная память должна быть не меньше 1 ГБ.',
            'computer.ram_gb.max' => 'Слишком большое значение оперативной памяти.',
        ]);

        DB::transaction(function () use ($workplace, $data) {
            $workplace->fill($data)->save();
            $workplace->computer()->updateOrCreate([], $data['computer'] ?? []);
        });

        return $workplace;
    }

    private function rooms()
    {
        return Room::all()->sortBy('name', SORT_NATURAL);
    }
}
