<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::withCount([
            'workplaces',
            'problems as open_problems_count' => fn ($query) => $query->whereIn('problems.status', Problem::OPEN),
        ])->get()->sortBy('name', SORT_NATURAL);

        return view('rooms.index', compact('rooms'));
    }

    public function create()
    {
        return view('rooms.form', ['room' => new Room()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|max:255|unique:rooms,name',
        ], [
            'name.required' => 'Введите номер или название аудитории.',
            'name.max' => 'Название слишком длинное.',
            'name.unique' => 'Такая аудитория уже есть.',
        ]);

        $room = Room::create($data);

        return redirect()->route('rooms.show', $room)->with('success', 'Аудитория добавлена.');
    }

    public function show(Room $room)
    {
        $workplaces = $room->workplaces()->with('computer')->withCount([
            'devices',
            'problems as open_problems_count' => fn ($query) => $query->whereIn('status', Problem::OPEN),
        ])->get()->sortBy('name', SORT_NATURAL);

        return view('rooms.show', compact('room', 'workplaces'));
    }

    public function edit(Room $room)
    {
        return view('rooms.form', compact('room'));
    }

    public function update(Request $request, Room $room)
    {
        $data = $request->validate([
            'name' => 'required|max:255|unique:rooms,name,' . $room->id,
        ], [
            'name.required' => 'Введите номер или название аудитории.',
            'name.max' => 'Название слишком длинное.',
            'name.unique' => 'Такая аудитория уже есть.',
        ]);

        $room->update($data);

        return redirect()->route('rooms.show', $room)->with('success', 'Изменения сохранены.');
    }

    public function destroy(Room $room)
    {
        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Аудитория удалена вместе с рабочими местами.');
    }
}
