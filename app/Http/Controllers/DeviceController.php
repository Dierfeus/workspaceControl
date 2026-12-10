<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceCategory;
use App\Models\Workplace;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function create(Request $request, Workplace $workplace)
    {
        $device = new Device(['device_category_id' => $request->integer('category') ?: null]);

        return view('devices.form', $this->formData($device, $workplace));
    }

    public function store(Request $request, Workplace $workplace)
    {
        $workplace->devices()->create($this->validated($request));

        return redirect()->route('workplaces.show', $workplace)->with('success', 'Устройство добавлено.');
    }

    public function edit(Device $device)
    {
        return view('devices.form', $this->formData($device, $device->workplace));
    }

    public function update(Request $request, Device $device)
    {
        $data = $this->validated($request) + $request->validate(['workplace_id' => ['required', 'integer', 'exists:workplaces,id']], ['workplace_id.required' => 'Выберите рабочее место.', 'workplace_id.exists' => 'Рабочее место не найдено.']);
        $device->update($data);

        return redirect()->route('workplaces.show', $device->workplace_id)->with('success', 'Изменения сохранены.');
    }

    public function destroy(Device $device)
    {
        $workplaceId = $device->workplace_id;
        $device->delete();

        return redirect()->route('workplaces.show', $workplaceId)->with('success', 'Устройство удалено.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'device_category_id' => ['required', 'integer', 'exists:device_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'inventory_number' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
        ], [
            'device_category_id.required' => 'Выберите категорию.',
            'device_category_id.exists' => 'Такой категории нет.',
            'name.required' => 'Введите название устройства.',
            'name.max' => 'Название слишком длинное (не более 255 символов).',
        ]);
    }

    private function formData(Device $device, Workplace $workplace): array
    {
        return [
            'device' => $device,
            'workplace' => $workplace->load('room'),
            'categories' => DeviceCategory::orderBy('id')->get(),
            'workplaces' => Workplace::with('room')->get()
                ->sortBy(fn ($w) => $w->room->name . ' ' . $w->name, SORT_NATURAL),
        ];
    }
}
