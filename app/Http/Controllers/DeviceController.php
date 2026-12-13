<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceCategory;
use App\Models\Workplace;
use App\Models\WorkplaceHistory;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function create(Request $request, Workplace $workplace)
    {
        $device = new Device(['device_category_id' => $request->query('category')]);

        return view('devices.form', $this->formData($device, $workplace));
    }

    public function store(Request $request, Workplace $workplace)
    {
        $data = $this->validated($request);

        $device = $workplace->devices()->create($data);
        WorkplaceHistory::add($workplace, 'Добавление устройства', 'Добавлено: ' . $device->label());

        return redirect()->route('workplaces.show', $workplace)->with('success', 'Устройство добавлено.');
    }

    public function edit(Device $device)
    {
        return view('devices.form', $this->formData($device, $device->workplace));
    }

    public function update(Request $request, Device $device)
    {
        $data = $this->validated($request);
        $data['workplace_id'] = $request->validate(['workplace_id' => 'required|exists:workplaces,id'], [
            'workplace_id.required' => 'Выберите рабочее место.',
        ])['workplace_id'];

        $oldWorkplace = $device->workplace;
        $device->fill($data);
        $text = WorkplaceHistory::changes($device, Device::LABELS);
        $moved = $device->isDirty('workplace_id');
        $device->save();
        $device->load('workplace.room', 'category');

        if ($moved) {
            WorkplaceHistory::add($oldWorkplace, 'Удаление устройства', 'Перенесено на место ' . $device->workplace->name . ': ' . $device->label());
            WorkplaceHistory::add($device->workplace, 'Добавление устройства', 'Перенесено с места ' . $oldWorkplace->name . ': ' . $device->label());
        }
        if ($text != '') {
            WorkplaceHistory::add($device->workplace, 'Изменение устройства', $device->label() . "\n" . $text);
        }

        return redirect()->route('workplaces.show', $device->workplace_id)->with('success', 'Изменения сохранены.');
    }

    public function destroy(Device $device)
    {
        WorkplaceHistory::add($device->workplace, 'Удаление устройства', 'Удалено: ' . $device->label());
        $workplaceId = $device->workplace_id;
        $device->delete();

        return redirect()->route('workplaces.show', $workplaceId)->with('success', 'Устройство удалено.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'device_category_id' => 'required|exists:device_categories,id',
            'name' => 'required|max:255',
            'manufacturer' => 'nullable|max:255',
            'model' => 'nullable|max:255',
            'inventory_number' => 'nullable|max:255',
            'serial_number' => 'nullable|max:255',
            'note' => 'nullable|max:5000',
        ], [
            'device_category_id.required' => 'Выберите категорию.',
            'name.required' => 'Введите название устройства.',
        ]);
    }

    private function formData(Device $device, Workplace $workplace): array
    {
        return [
            'device' => $device,
            'workplace' => $workplace->load('room'),
            'categories' => DeviceCategory::all(),
            'workplaces' => Workplace::with('room')->get()
                ->sortBy(fn ($w) => $w->room->name . ' ' . $w->name, SORT_NATURAL),
        ];
    }
}
