<?php

namespace App\Http\Controllers;

use App\Models\Computer;
use App\Models\Device;
use App\Models\Workplace;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $results = collect();

        if ($search !== '') {
            $like = "%{$search}%";

            $computers = Workplace::with(['room', 'computer'])
                ->whereHas('computer', fn ($query) => $query
                    ->where('inventory_number', 'like', $like)
                    ->orWhere('name', 'like', $like))
                ->get()
                ->map(fn (Workplace $workplace) => [
                    'category' => 'Компьютер',
                    'name' => $workplace->computer->name,
                    'inventory_number' => $workplace->computer->inventory_number,
                    'workplace' => $workplace,
                ]);

            $devices = Device::with(['category', 'workplace.room'])
                ->where('inventory_number', 'like', $like)
                ->get()
                ->map(fn (Device $device) => [
                    'category' => $device->category->name,
                    'name' => $device->name,
                    'inventory_number' => $device->inventory_number,
                    'workplace' => $device->workplace,
                ]);

            $results = $computers->toBase()->merge($devices);
        }

        return view('search.index', compact('search', 'results'));
    }
}
