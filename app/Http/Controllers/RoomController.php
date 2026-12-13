<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::withCount('workplaces')->get()->sortBy('name', SORT_NATURAL);

        $open = Problem::open()
            ->join('workplaces', 'workplaces.id', '=', 'problems.workplace_id')
            ->selectRaw('workplaces.room_id as room_id, count(*) as c')
            ->groupBy('workplaces.room_id')->pluck('c', 'room_id');

        return view('rooms.index', compact('rooms', 'open'));
    }

    public function create()
    {
        return view('rooms.form', ['room' => new Room()]);
    }

    public function store(Request $request)
    {
        $room = Room::create($this->validated($request, null));

        return redirect()->route('rooms.show', $room)->with('success', 'Аудитория добавлена.');
    }

    public function show(Room $room)
    {
        $workplaces = $room->workplaces()->with('computer')->withCount([
            'devices',
            'problems as open_problems_count' => fn ($query) => $query->open(),
        ])->get()->sortBy('name', SORT_NATURAL);

        return view('rooms.show', compact('room', 'workplaces'));
    }

    public function edit(Room $room)
    {
        return view('rooms.form', compact('room'));
    }

    public function update(Request $request, Room $room)
    {
        $room->update($this->validated($request, $room));

        return redirect()->route('rooms.show', $room)->with('success', 'Изменения сохранены.');
    }

    public function destroy(Room $room)
    {
        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Аудитория удалена вместе с рабочими местами.');
    }

    private function validated(Request $request, ?Room $room): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('rooms', 'name')->ignore($room?->id)],
        ], [
            'name.required' => 'Введите номер или название аудитории.',
            'name.max' => 'Название слишком длинное (не более 255 символов).',
            'name.unique' => 'Такая аудитория уже есть.',
        ]);
    }
}
