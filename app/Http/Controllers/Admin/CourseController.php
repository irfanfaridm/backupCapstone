<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Course;
use App\Services\ImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::with('koordinator')->orderBy('name')->paginate(10);
        return view('admin.courses.index', compact('courses'));
    }

    public function create()
    {
        $lecturers = \App\Models\Models\Lecturer::orderBy('name')->get();
        return view('admin.courses.create', compact('lecturers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required','string','max:50','unique:courses,code'],
            'name' => ['required','string','max:150'],
            'sks' => ['required','integer','min:1','max:6'],
            'semester' => ['required','integer','min:1','max:8'],
            'koordinator_id' => ['nullable','exists:lecturers,id'],
        ]);

        Course::create($validated);
        return redirect()->route('admin.courses.index')->with('success','Mata kuliah ditambahkan');
    }

    public function edit(Course $course)
    {
        $lecturers = \App\Models\Models\Lecturer::orderBy('name')->get();
        return view('admin.courses.edit', compact('course', 'lecturers'));
    }

    public function update(Request $request, Course $course)
    {
        $validated = $request->validate([
            'code' => ['required','string','max:50','unique:courses,code,'.$course->id],
            'name' => ['required','string','max:150'],
            'sks' => ['required','integer','min:1','max:6'],
            'semester' => ['required','integer','min:1','max:8'],
            'koordinator_id' => ['nullable','exists:lecturers,id'],
        ]);

        $course->update($validated);
        return redirect()->route('admin.courses.index')->with('success','Mata kuliah diperbarui');
    }

    public function destroy(Course $course)
    {
        $course->delete();
        return redirect()->route('admin.courses.index')->with('success','Mata kuliah dihapus');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ]);

        try {
            $rows = ImportService::parseFile($request->file('file'));
            
            if (empty($rows)) {
                return redirect()->route('admin.courses.index')
                    ->with('error', 'File kosong atau format tidak valid.');
            }

            $imported = 0;
            $errors = [];
            $lecturers = \App\Models\Models\Lecturer::all()->keyBy('kode_dosen');

            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                try {
                    // Expected columns: kode, nama, sks, semester, koordinator_kode (optional)
                    $kode = trim($row['kode'] ?? $row['Kode'] ?? $row['code'] ?? '');
                    $nama = trim($row['nama'] ?? $row['Nama'] ?? $row['name'] ?? '');
                    $sks = isset($row['sks']) ? (int)$row['sks'] : (isset($row['SKS']) ? (int)$row['SKS'] : 3);
                    $semester = isset($row['semester']) ? (int)$row['semester'] : (isset($row['Semester']) ? (int)$row['Semester'] : 1);
                    $koordinatorKode = trim($row['koordinator_kode'] ?? $row['Koordinator Kode'] ?? $row['koordinator'] ?? '');

                    if (empty($kode) || empty($nama)) {
                        $errors[] = "Baris " . ($index + 2) . ": Kode dan Nama wajib diisi";
                        continue;
                    }

                    if ($sks < 1 || $sks > 6) {
                        $errors[] = "Baris " . ($index + 2) . ": SKS harus antara 1-6";
                        continue;
                    }

                    if ($semester < 1 || $semester > 8) {
                        $errors[] = "Baris " . ($index + 2) . ": Semester harus antara 1-8";
                        continue;
                    }

                    $koordinatorId = null;
                    if (!empty($koordinatorKode) && $lecturers->has($koordinatorKode)) {
                        $koordinatorId = $lecturers[$koordinatorKode]->id;
                    }

                    // Check if course exists
                    $course = Course::where('code', $kode)->first();
                    
                    if ($course) {
                        // Update existing
                        $course->update([
                            'name' => $nama,
                            'sks' => $sks,
                            'semester' => $semester,
                            'koordinator_id' => $koordinatorId,
                        ]);
                    } else {
                        // Create new
                        Course::create([
                            'code' => $kode,
                            'name' => $nama,
                            'sks' => $sks,
                            'semester' => $semester,
                            'koordinator_id' => $koordinatorId,
                        ]);
                    }

                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Baris " . ($index + 2) . ": " . $e->getMessage();
                    Log::error('Import course error', ['row' => $row, 'error' => $e->getMessage()]);
                }
            }

            DB::commit();

            $message = "Berhasil mengimpor {$imported} mata kuliah.";
            if (!empty($errors)) {
                $message .= " Terjadi " . count($errors) . " error: " . implode('; ', array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $message .= " dan " . (count($errors) - 5) . " error lainnya.";
                }
            }

            return redirect()->route('admin.courses.index')
                ->with(empty($errors) ? 'success' : 'warning', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.courses.index')
                ->with('error', 'Gagal mengimpor file: ' . $e->getMessage());
        }
    }
}
