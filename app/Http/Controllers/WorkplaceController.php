<?php

namespace App\Http\Controllers;

use App\Models\DeviceCategory;
use App\Models\Room;
use App\Models\Workplace;
use App\Models\WorkplaceHistory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkplaceController extends Controller
{
    public function index(Request $request)
    {
        $roomId = $request->query('room_id');
        $search = trim($request->query('q', ''));

        $workplaces = Workplace::with(['room', 'computer'])
            ->when($roomId, fn ($query) => $query->where('room_id', $roomId))
            ->when($search != '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%$search%")
                    ->orWhereHas('computer', fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('inventory_number', 'like', "%$search%"));
            }))
            ->get()
            ->sortBy(fn ($workplace) => $workplace->room->name . ' ' . $workplace->name, SORT_NATURAL);

        $rooms = Room::all()->sortBy('name', SORT_NATURAL);

        return view('workplaces.index', compact('workplaces', 'rooms', 'roomId', 'search'));
    }

    public function create(Request $request)
    {
        $rooms = Room::all()->sortBy('name', SORT_NATURAL);

        if ($rooms->isEmpty()) {
            return redirect()->route('rooms.create')->with('error', 'Сначала добавьте аудиторию.');
        }

        $workplace = new Workplace(['room_id' => $request->query('room_id')]);

        return view('workplaces.form', compact('workplace', 'rooms'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, 0);

        $workplace = Workplace::create($data);
        WorkplaceHistory::add($workplace, 'Создание', 'Создано рабочее место ' . $workplace->name . '.');
        $workplace->saveComputer($data['computer'] ?? []);

        return redirect()->route('workplaces.show', $workplace)->with('success', 'Рабочее место добавлено.');
    }

    public function show(Workplace $workplace)
    {
        $workplace->load(['room', 'computer', 'devices.category']);

        $problems = $workplace->problems()->with(['author', 'technician'])->latest('id')->get();
        $histories = $workplace->histories()->with('user')->latest('id')->get();

        // Обязательная периферия (монитор, клавиатура, мышь) показывается отдельно.
        $peripherals = $workplace->devices->filter(fn ($device) => $device->category->is_required);
        $extraDevices = $workplace->devices->reject(fn ($device) => $device->category->is_required);

        $missing = DeviceCategory::where('is_required', true)
            ->whereNotIn('id', $peripherals->pluck('device_category_id'))
            ->get();

        return view('workplaces.show', compact('workplace', 'peripherals', 'extraDevices', 'missing', 'problems', 'histories'));
    }

    public function edit(Workplace $workplace)
    {
        $rooms = Room::all()->sortBy('name', SORT_NATURAL);

        return view('workplaces.form', compact('workplace', 'rooms'));
    }

    public function update(Request $request, Workplace $workplace)
    {
        $data = $this->validated($request, $workplace->id);

        $oldRoom = $workplace->room->name;
        $workplace->fill($data);
        $text = WorkplaceHistory::changes($workplace, Workplace::LABELS);
        $moved = $workplace->isDirty('room_id');
        $workplace->save();
        $workplace->load('room');

        if ($moved) {
            WorkplaceHistory::add($workplace, 'Перемещение', 'Аудитория: ' . $oldRoom . ' → ' . $workplace->room->name);
        }
        if ($text != '') {
            WorkplaceHistory::add($workplace, 'Изменение сведений', $text);
        }
        $workplace->saveComputer($data['computer'] ?? []);

        return redirect()->route('workplaces.show', $workplace)->with('success', 'Изменения сохранены.');
    }

    public function destroy(Workplace $workplace)
    {
        // Запись в истории остаётся и после удаления места.
        WorkplaceHistory::add($workplace, 'Удаление', 'Удалено рабочее место ' . $workplace->name . '.');
        $roomId = $workplace->room_id;
        $workplace->delete();

        return redirect()->route('rooms.show', $roomId)->with('success', 'Рабочее место удалено.');
    }

    private function validated(Request $request, int $id): array
    {
        return $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'name' => ['required', 'max:255', Rule::unique('workplaces', 'name')->where('room_id', $request->room_id)->ignore($id)],
            'inventoried_at' => 'nullable|date|before_or_equal:today',
            'note' => 'nullable|max:5000',
            'computer.name' => 'nullable|max:255',
            'computer.inventory_number' => 'nullable|max:255',
            'computer.manufacturer' => 'nullable|max:255',
            'computer.model' => 'nullable|max:255',
            'computer.motherboard' => 'nullable|max:255',
            'computer.cpu' => 'nullable|max:255',
            'computer.ram_gb' => 'nullable|integer|min:1|max:4096',
            'computer.ram_modules' => 'nullable|max:5000',
            'computer.gpu' => 'nullable|max:255',
            'computer.storage' => 'nullable|max:5000',
            'computer.os' => 'nullable|max:255',
        ], [
            'room_id.required' => 'Выберите аудиторию.',
            'name.required' => 'Введите название рабочего места.',
            'name.unique' => 'В этой аудитории уже есть место с таким названием.',
            'inventoried_at.date' => 'Дата указана неверно.',
            'inventoried_at.before_or_equal' => 'Дата инвентаризации не может быть в будущем.',
            'computer.ram_gb.integer' => 'Оперативная память указывается целым числом гигабайт.',
            'computer.ram_gb.min' => 'Оперативная память должна быть не меньше 1 ГБ.',
        ]);
    }
}
