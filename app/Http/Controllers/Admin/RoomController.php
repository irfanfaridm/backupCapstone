<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Building;
use App\Models\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::with('building')->orderBy('id','desc')->paginate(10);
        return view('admin.rooms.index', compact('rooms'));
    }

    public function create()
    {
        $buildings = Building::orderBy('name')->get();
        return view('admin.rooms.create', compact('buildings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'building_id' => ['required','exists:buildings,id'],
            'code' => ['required','string','max:50'],
            'capacity' => ['required','integer','min:1'],
        ]);

        Room::create($validated);
        return redirect()->route('admin.rooms.index')->with('success','Ruang ditambahkan');
    }

    public function edit(Room $room)
    {
        $buildings = Building::orderBy('name')->get();
        return view('admin.rooms.edit', compact('room','buildings'));
    }

    public function update(Request $request, Room $room)
    {
        $validated = $request->validate([
            'building_id' => ['required','exists:buildings,id'],
            'code' => ['required','string','max:50'],
            'capacity' => ['required','integer','min:1'],
        ]);

        $room->update($validated);
        return redirect()->route('admin.rooms.index')->with('success','Ruang diperbarui');
    }

    public function destroy(Room $room)
    {
        $room->delete();
        return redirect()->route('admin.rooms.index')->with('success','Ruang dihapus');
    }
}
