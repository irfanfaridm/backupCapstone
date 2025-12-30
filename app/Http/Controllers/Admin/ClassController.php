<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\StudentClass;
use App\Services\ImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClassController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $classes = StudentClass::orderBy('prodi')->orderBy('angkatan', 'desc')->orderBy('tipe_kelas')->paginate(10);
        return view('admin.classes.index', compact('classes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.classes.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'prodi' => ['required', 'string', 'max:200'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'tipe_kelas' => ['required', 'in:REG,INT,EKSTENSI'],
            'jumlah_aktif' => ['required', 'integer', 'min:0'],
            'jumlah_cuti' => ['required', 'integer', 'min:0'],
        ]);

        // Check if class already exists
        $existing = StudentClass::where('prodi', $validated['prodi'])
            ->where('angkatan', $validated['angkatan'])
            ->where('tipe_kelas', $validated['tipe_kelas'])
            ->first();

        if ($existing) {
            return redirect()->route('admin.classes.create')
                ->withInput()
                ->with('error', 'Kelas dengan PRODI, Angkatan, dan Tipe Kelas tersebut sudah ada.');
        }

        StudentClass::create($validated);
        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(StudentClass $class)
    {
        return view('admin.classes.show', compact('class'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(StudentClass $class)
    {
        return view('admin.classes.edit', compact('class'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, StudentClass $class)
    {
        $validated = $request->validate([
            'prodi' => ['required', 'string', 'max:200'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'tipe_kelas' => ['required', 'in:REG,INT,EKSTENSI'],
            'jumlah_aktif' => ['required', 'integer', 'min:0'],
            'jumlah_cuti' => ['required', 'integer', 'min:0'],
        ]);

        // Check if another class with same prodi, angkatan, tipe_kelas exists
        $existing = StudentClass::where('prodi', $validated['prodi'])
            ->where('angkatan', $validated['angkatan'])
            ->where('tipe_kelas', $validated['tipe_kelas'])
            ->where('id', '!=', $class->id)
            ->first();

        if ($existing) {
            return redirect()->route('admin.classes.edit', $class)
                ->withInput()
                ->with('error', 'Kelas dengan PRODI, Angkatan, dan Tipe Kelas tersebut sudah ada.');
        }

        $class->update($validated);
        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StudentClass $class)
    {
        // Check if there are related course_classes records
        if ($class->courseClasses()->exists()) {
            return redirect()->route('admin.classes.index')
                ->with('error', 'Kelas tidak dapat dihapus karena masih digunakan dalam kelas mata kuliah. Hapus terlebih dahulu kelas mata kuliah yang terkait.');
        }

        try {
            $class->delete();
            return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil dihapus');
        } catch (\Exception $e) {
            Log::error('Error deleting class', ['class_id' => $class->id, 'error' => $e->getMessage()]);
            return redirect()->route('admin.classes.index')
                ->with('error', 'Gagal menghapus kelas: ' . $e->getMessage());
        }
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ]);

        try {
            $rows = ImportService::parseFile($request->file('file'));
            
            if (empty($rows)) {
                return redirect()->route('admin.classes.index')
                    ->with('error', 'File kosong atau format tidak valid.');
            }

            $imported = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                try {
                    // Helper function to get value from array with multiple key variations (case-insensitive)
                    $getValue = function($row, $keys, $allowZero = false) {
                        // First try exact match
                        foreach ($keys as $key) {
                            if (isset($row[$key])) {
                                $value = trim($row[$key]);
                                if ($allowZero || !empty($value)) {
                                    return $value;
                                }
                            }
                        }
                        // Then try case-insensitive match
                        foreach ($row as $rowKey => $value) {
                            foreach ($keys as $key) {
                                if (strcasecmp(trim($rowKey), trim($key)) === 0) {
                                    $trimmedValue = trim($value);
                                    if ($allowZero || !empty($trimmedValue)) {
                                        return $trimmedValue;
                                    }
                                }
                            }
                        }
                        return '';
                    };

                    // Expected columns: prodi, angkatan, tipe_kelas, jumlah_aktif, jumlah_cuti
                    $prodi = $getValue($row, ['prodi', 'PRODI', 'Prodi', 'program_study', 'Program Study']);
                    $angkatan = $getValue($row, ['angkatan', 'ANGKATAN', 'Angkatan', 'cohort', 'Cohort', 'tahun', 'Tahun']);
                    $tipeKelas = strtoupper($getValue($row, ['tipe_kelas', 'Tipe Kelas', 'tipe', 'Tipe', 'type', 'Type', 'kelas', 'Kelas']));
                    $jumlahAktif = $getValue($row, ['jumlah_aktif', 'Jumlah Aktif', 'aktif', 'Aktif', 'jumlah aktif', 'JUMLAH AKTIF'], true);
                    $jumlahCuti = $getValue($row, ['jumlah_cuti', 'Jumlah Cuti', 'cuti', 'Cuti', 'jumlah cuti', 'JUMLAH CUTI'], true);

                    // Validate required fields
                    if (empty($prodi)) {
                        $errors[] = "Baris " . ($index + 2) . ": PRODI wajib diisi";
                        continue;
                    }

                    if (empty($angkatan) || !is_numeric($angkatan)) {
                        $errors[] = "Baris " . ($index + 2) . ": Angkatan harus berupa angka tahun (2000-2100)";
                        continue;
                    }

                    $angkatan = (int)$angkatan;
                    if ($angkatan < 2000 || $angkatan > 2100) {
                        $errors[] = "Baris " . ($index + 2) . ": Angkatan harus antara 2000-2100";
                        continue;
                    }

                    if (empty($tipeKelas) || !in_array($tipeKelas, ['REG', 'INT', 'EKSTENSI'])) {
                        $errors[] = "Baris " . ($index + 2) . ": Tipe Kelas harus REG, INT, atau EKSTENSI";
                        continue;
                    }

                    $jumlahAktif = empty($jumlahAktif) ? 0 : (int)$jumlahAktif;
                    $jumlahCuti = empty($jumlahCuti) ? 0 : (int)$jumlahCuti;

                    if ($jumlahAktif < 0 || $jumlahCuti < 0) {
                        $errors[] = "Baris " . ($index + 2) . ": Jumlah Aktif dan Jumlah Cuti harus >= 0";
                        continue;
                    }

                    // Check if class exists (by prodi, angkatan, tipe_kelas)
                    $class = StudentClass::where('prodi', $prodi)
                        ->where('angkatan', $angkatan)
                        ->where('tipe_kelas', $tipeKelas)
                        ->first();
                    
                    if ($class) {
                        // Update existing
                        $class->update([
                            'jumlah_aktif' => $jumlahAktif,
                            'jumlah_cuti' => $jumlahCuti,
                        ]);
                    } else {
                        // Create new
                        StudentClass::create([
                            'prodi' => $prodi,
                            'angkatan' => $angkatan,
                            'tipe_kelas' => $tipeKelas,
                            'jumlah_aktif' => $jumlahAktif,
                            'jumlah_cuti' => $jumlahCuti,
                        ]);
                    }

                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Baris " . ($index + 2) . ": " . $e->getMessage();
                    Log::error('Import class error', ['row' => $row, 'error' => $e->getMessage()]);
                }
            }

            DB::commit();

            $message = "Berhasil mengimpor {$imported} kelas.";
            if (!empty($errors)) {
                $message .= " Terjadi " . count($errors) . " error: " . implode('; ', array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $message .= " dan " . (count($errors) - 5) . " error lainnya.";
                }
            }

            return redirect()->route('admin.classes.index')
                ->with(empty($errors) ? 'success' : 'warning', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.classes.index')
                ->with('error', 'Gagal mengimpor file: ' . $e->getMessage());
        }
    }
}
