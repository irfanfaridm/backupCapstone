<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Building;
use App\Models\Models\Room;
use App\Services\ImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RoomController extends Controller
{
    public function index()
    {
        // Tampilkan 10 item per halaman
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

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ]);

        try {
            $rows = ImportService::parseFile($request->file('file'));
            
            if (empty($rows)) {
                return redirect()->route('admin.rooms.index')
                    ->with('error', 'File kosong atau format tidak valid.');
            }

            $imported = 0;
            $errors = [];
            $buildingsCreated = [];
            $buildings = Building::all()->keyBy(function($building) {
                return strtolower($building->name);
            });

            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                try {
                    // Expected columns: gedung (building name), kode, kapasitas
                    $gedungNama = trim($row['gedung'] ?? $row['Gedung'] ?? $row['building'] ?? '');
                    $kode = trim($row['kode'] ?? $row['Kode'] ?? $row['code'] ?? '');
                    $kapasitas = isset($row['kapasitas']) ? (int)$row['kapasitas'] : (isset($row['Kapasitas']) ? (int)$row['Kapasitas'] : (isset($row['capacity']) ? (int)$row['capacity'] : null));

                    if (empty($gedungNama) || empty($kode)) {
                        $errors[] = "Baris " . ($index + 2) . ": Gedung dan Kode wajib diisi";
                        continue;
                    }

                    if (empty($kapasitas) || $kapasitas < 1) {
                        $errors[] = "Baris " . ($index + 2) . ": Kapasitas harus lebih dari 0";
                        continue;
                    }

                    // Find building by name (case insensitive)
                    $building = $buildings->get(strtolower($gedungNama));
                    
                    if (!$building) {
                        // Try to find by code or partial name match
                        $building = Building::where('name', 'like', '%' . $gedungNama . '%')
                            ->orWhere('code', 'like', '%' . $gedungNama . '%')
                            ->first();
                        
                        if (!$building) {
                            // Auto-create building if not found
                            // Generate code from name (extract meaningful parts)
                            $cleanName = preg_replace('/[^a-zA-Z0-9\s]/', '', $gedungNama);
                            $words = explode(' ', $cleanName);
                            
                            // Try to create code from first letters of words
                            if (count($words) > 1) {
                                $code = strtoupper(substr($words[0], 0, 2) . substr($words[1], 0, 2));
                            } else {
                                $code = strtoupper(substr($cleanName, 0, 4));
                            }
                            
                            // Remove spaces and ensure uppercase
                            $code = strtoupper(preg_replace('/\s+/', '', $code));
                            
                            if (empty($code) || strlen($code) < 2) {
                                $code = 'BLD' . ($index + 1);
                            }
                            
                            // Ensure code is unique
                            $originalCode = $code;
                            $counter = 1;
                            while (Building::where('code', $code)->exists()) {
                                $code = $originalCode . $counter;
                                $counter++;
                            }
                            
                            $building = Building::create([
                                'code' => $code,
                                'name' => $gedungNama,
                            ]);
                            
                            // Track created buildings
                            $buildingsCreated[] = $gedungNama;
                            
                            // Update buildings cache
                            $buildings[strtolower($gedungNama)] = $building;
                        }
                    }

                    // Check if room exists (by code and building)
                    $room = Room::where('code', $kode)
                        ->where('building_id', $building->id)
                        ->first();
                    
                    if ($room) {
                        // Update existing
                        $room->update([
                            'capacity' => $kapasitas,
                        ]);
                    } else {
                        // Create new
                        Room::create([
                            'building_id' => $building->id,
                            'code' => $kode,
                            'capacity' => $kapasitas,
                        ]);
                    }

                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Baris " . ($index + 2) . ": " . $e->getMessage();
                    Log::error('Import room error', ['row' => $row, 'error' => $e->getMessage()]);
                }
            }

            DB::commit();

            $message = "Berhasil mengimpor {$imported} ruangan.";
            if (!empty($buildingsCreated)) {
                $uniqueBuildings = array_unique($buildingsCreated);
                $message .= " Gedung yang dibuat otomatis: " . implode(', ', $uniqueBuildings) . ".";
            }
            if (!empty($errors)) {
                $message .= " Terjadi " . count($errors) . " error: " . implode('; ', array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $message .= " dan " . (count($errors) - 5) . " error lainnya.";
                }
            }

            return redirect()->route('admin.rooms.index')
                ->with(empty($errors) ? 'success' : 'warning', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.rooms.index')
                ->with('error', 'Gagal mengimpor file: ' . $e->getMessage());
        }
    }
}
