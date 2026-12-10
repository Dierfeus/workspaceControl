<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\Room;
use Illuminate\Http\Request;

/** Просмотр аудиторий для техника (только просмотр). */
class RoomViewController extends Controller
{
    public function index(Request $request)
    {
        $rooms = Room::withCount('workplaces')->get()->sortBy('name', SORT_NATURAL);

        $open = Problem::open()
            ->join('workplaces', 'workplaces.id', '=', 'problems.workplace_id')
            ->whereIn('workplaces.room_id', $rooms->pluck('id'))
            ->selectRaw('workplaces.room_id as room_id, count(*) as c')
            ->groupBy('workplaces.room_id')->pluck('c', 'room_id');

        return view('rooms.mine', compact('rooms', 'open'));
    }

    public function show(Request $request, Room $room)
    {
        $workplaces = $room->workplaces()->with('computer')->withCount([
            'problems as open_problems_count' => fn ($query) => $query->open(),
        ])->get()->sortBy('name', SORT_NATURAL);

        return view('rooms.view', compact('room', 'workplaces'));
    }
}
