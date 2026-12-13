<?php

namespace App\Http\Controllers;

use App\Models\Computer;
use App\Models\Device;
use Illuminate\Http\Request;

/** Поиск по инвентарному номеру или имени компьютера. */
class SearchController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->query('q', ''));
        $computers = collect();
        $devices = collect();

        if ($search != '') {
            $computers = Computer::with('workplace.room')
                ->where('inventory_number', 'like', "%$search%")
                ->orWhere('name', 'like', "%$search%")
                ->get();

            $devices = Device::with(['category', 'workplace.room'])
                ->where('inventory_number', 'like', "%$search%")
                ->get();
        }

        return view('search.index', compact('search', 'computers', 'devices'));
    }
}
