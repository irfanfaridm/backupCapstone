<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Lecturer;
use App\Services\ImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LecturerController extends Controller
{
    public function index()
    {
        $lecturers = Lecturer::with('courses')->orderBy('name')->paginate(10);
        return view('admin.lecturers.index', compact('lecturers'));
    }

    public function create()
    {
        $courses = \App\Models\Models\Course::orderBy('name')->get();
        return view('admin.lecturers.create', compact('courses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_dosen' => ['required','string','max:50','unique:lecturers,kode_dosen'],
            'name' => ['required','string','max:150'],
            'type' => ['required','in:struktural,biasa,tidak_tetap'],
            'max_sks' => ['nullable','integer','min:1'],
            'max_courses_per_day' => ['nullable','integer','min:1'],
            'course_ids' => ['array'],
            'course_ids.*' => ['exists:courses,id'],
        ]);

        $courseIds = $request->input('course_ids', []);
        $lecturer = Lecturer::create($validated);
        $lecturer->courses()->sync($courseIds);
        return redirect()->route('admin.lecturers.index')->with('success','Dosen berhasil ditambahkan');
    }

    public function edit(Lecturer $lecturer)
    {
        $courses = \App\Models\Models\Course::orderBy('name')->get();
        $selected = $lecturer->courses()->pluck('courses.id')->all();
        return view('admin.lecturers.edit', compact('lecturer','courses','selected'));
    }

    public function update(Request $request, Lecturer $lecturer)
    {
        $validated = $request->validate([
            'kode_dosen' => ['required','string','max:50','unique:lecturers,kode_dosen,'.$lecturer->id],
            'name' => ['required','string','max:150'],
            'type' => ['required','in:struktural,biasa,tidak_tetap'],
            'max_sks' => ['nullable','integer','min:1'],
            'max_courses_per_day' => ['nullable','integer','min:1'],
            'course_ids' => ['array'],
            'course_ids.*' => ['exists:courses,id'],
        ]);

        $courseIds = $request->input('course_ids', []);
        $lecturer->update($validated);
        $lecturer->courses()->sync($courseIds);
        return redirect()->route('admin.lecturers.index')->with('success','Dosen diperbarui');
    }

    public function destroy(Lecturer $lecturer)
    {
        $lecturer->delete();
        return redirect()->route('admin.lecturers.index')->with('success','Dosen dihapus');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'], // 10MB max
        ]);

        try {
            $rows = ImportService::parseFile($request->file('file'));
            
            if (empty($rows)) {
                return redirect()->route('admin.lecturers.index')
                    ->with('error', 'File kosong atau format tidak valid.');
            }

            $imported = 0;
            $errors = [];
            $courses = \App\Models\Models\Course::all()->keyBy('code');

            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                try {
                    // Helper function to get value from array with multiple key variations (case-insensitive)
                    $getValue = function($row, $keys) {
                        // First try exact match
                        foreach ($keys as $key) {
                            if (isset($row[$key]) && !empty(trim($row[$key]))) {
                                return trim($row[$key]);
                            }
                        }
                        // Then try case-insensitive match
                        foreach ($row as $rowKey => $value) {
                            foreach ($keys as $key) {
                                if (strcasecmp(trim($rowKey), trim($key)) === 0 && !empty(trim($value))) {
                                    return trim($value);
                                }
                            }
                        }
                        return '';
                    };
                    
                    // Expected columns: kode_dosen (or kode), nama, jenis, max_sks, max_courses_per_day, mata_kuliah (comma-separated course codes)
                    // Support multiple column name variations (case-insensitive)
                    $kodeDosen = $getValue($row, ['kode_dosen', 'Kode Dosen', 'kode', 'Kode', 'code', 'Code', 'kode dosen']);
                    $nama = $getValue($row, ['nama', 'Nama', 'name', 'Name', 'nama dosen', 'Nama Dosen']);
                    $jenis = trim($row['jenis'] ?? $row['Jenis'] ?? $row['type'] ?? $row['Type'] ?? 'biasa');
                    $maxSks = isset($row['max_sks']) ? (int)$row['max_sks'] : (isset($row['Max SKS']) ? (int)$row['Max SKS'] : (isset($row['max_sks']) ? (int)$row['max_sks'] : 12));
                    $maxPerHari = isset($row['max_courses_per_day']) ? (int)$row['max_courses_per_day'] : (isset($row['Max/Hari']) ? (int)$row['Max/Hari'] : (isset($row['max_per_hari']) ? (int)$row['max_per_hari'] : 3));
                    $mataKuliahCodes = trim($row['mata_kuliah'] ?? $row['Mata Kuliah'] ?? $row['courses'] ?? $row['mata_kuliah'] ?? '');

                    if (empty($kodeDosen) || empty($nama)) {
                        $errors[] = "Baris " . ($index + 2) . ": Kode Dosen dan Nama wajib diisi";
                        continue;
                    }

                    // Normalize jenis
                    $jenisMap = [
                        'struktural' => 'struktural',
                        'tetap' => 'biasa',
                        'biasa' => 'biasa',
                        'luar biasa' => 'tidak_tetap',
                        'tidak_tetap' => 'tidak_tetap',
                        'tidak tetap' => 'tidak_tetap',
                    ];
                    $jenis = strtolower($jenis);
                    $jenis = $jenisMap[$jenis] ?? 'biasa';

                    // Check if lecturer exists
                    $lecturer = Lecturer::where('kode_dosen', $kodeDosen)->first();
                    
                    if ($lecturer) {
                        // Update existing
                        $lecturer->update([
                            'name' => $nama,
                            'type' => $jenis,
                            'max_sks' => $maxSks ?: null,
                            'max_courses_per_day' => $maxPerHari ?: null,
                        ]);
                    } else {
                        // Create new
                        $lecturer = Lecturer::create([
                            'kode_dosen' => $kodeDosen,
                            'name' => $nama,
                            'type' => $jenis,
                            'max_sks' => $maxSks ?: null,
                            'max_courses_per_day' => $maxPerHari ?: null,
                        ]);
                    }

                    // Handle mata kuliah
                    if (!empty($mataKuliahCodes)) {
                        $courseCodes = array_map('trim', explode(',', $mataKuliahCodes));
                        $courseIds = [];
                        foreach ($courseCodes as $code) {
                            if ($courses->has($code)) {
                                $courseIds[] = $courses[$code]->id;
                            }
                        }
                        $lecturer->courses()->sync($courseIds);
                    }

                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Baris " . ($index + 2) . ": " . $e->getMessage();
                    Log::error('Import lecturer error', ['row' => $row, 'error' => $e->getMessage()]);
                }
            }

            DB::commit();

            $message = "Berhasil mengimpor {$imported} dosen.";
            if (!empty($errors)) {
                $message .= " Terjadi " . count($errors) . " error: " . implode('; ', array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $message .= " dan " . (count($errors) - 5) . " error lainnya.";
                }
            }

            return redirect()->route('admin.lecturers.index')
                ->with(empty($errors) ? 'success' : 'warning', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.lecturers.index')
                ->with('error', 'Gagal mengimpor file: ' . $e->getMessage());
        }
    }
}
