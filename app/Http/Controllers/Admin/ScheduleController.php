<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Schedule;
use App\Services\Scheduler\ConstraintScheduler;
use App\Services\Scheduler\ConstraintValidator;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * Helper untuk mendapatkan max SKS dosen
     */
    private function getMaxSksForLecturer($lecturer): int
    {
        if ($lecturer->type === 'struktural') {
            $name = strtolower($lecturer->name);
            if (str_contains($name, 'dekan')) {
                return 6;
            }
            if (str_contains($name, 'wadek') || str_contains($name, 'wakil dekan')) {
                return 6;
            }
            return 9; // Kaprodi, Sekprodi, KaUR
        }
        
        if ($lecturer->type === 'tidak_tetap') {
            return 18;
        }
        
        return $lecturer->max_sks ?: 12; // Tetap
    }
    
    public function index()
    {
        // Ambil data untuk diagnostic (limit untuk performa)
        $teachingAssignments = \App\Models\Models\TeachingAssignment::with([
            'courseClass:id,course_id,class_id,class_code',
            'courseClass.course:id,name,code,semester',
            'courseClass.studentClass:id,name,level'
        ])->whereHas('courseClass.course', function($q) {
            $q->whereIn('semester', [1, 3, 5, 7]); // semester ganjil
        })->limit(100)->get(); // Limit untuk performa
        
        $courseClassesCount = \App\Models\Models\CourseClass::whereHas('course', function($q) {
            $q->whereIn('semester', [1, 3, 5, 7]);
        })->count();
        
        $studentClassesLevel1 = \App\Models\Models\StudentClass::where('level', 1)->count();
        
        // Cek apakah ada timeslot
        $timeslotsCount = \App\Models\Models\Timeslot::count();
        
        return view('admin.schedule.index', compact('teachingAssignments', 'courseClassesCount', 'studentClassesLevel1', 'timeslotsCount'));
    }
    
    public function createTimeslots()
    {
        $created = 0;
        
        // Timeslot default: Mon-Fri, 5 slots/day
        $days = ['Mon','Tue','Wed','Thu','Fri'];
        $blocks = [
            ['08:00','09:40'],
            ['10:00','11:40'],
            ['13:00','14:40'], // Setelah jam istirahat
            ['15:00','16:40'],
            ['17:00','18:40'],
        ];
        
        foreach ($days as $day) {
            foreach ($blocks as $block) {
                $timeslot = \App\Models\Models\Timeslot::firstOrCreate(
                    [
                        'day' => $day,
                        'start_time' => $block[0],
                        'end_time' => $block[1],
                    ]
                );
                
                if ($timeslot->wasRecentlyCreated) {
                    $created++;
                }
            }
        }
        
        // Tambahkan juga Sabtu untuk dosen luar biasa (opsional)
        $saturdayBlocks = [
            ['08:00','09:40'],
            ['10:00','11:40'],
            ['13:00','14:40'],
        ];
        
        foreach ($saturdayBlocks as $block) {
            $timeslot = \App\Models\Models\Timeslot::firstOrCreate(
                [
                    'day' => 'Sat',
                    'start_time' => $block[0],
                    'end_time' => $block[1],
                ]
            );
            
            if ($timeslot->wasRecentlyCreated) {
                $created++;
            }
        }
        
        return redirect()->route('admin.schedule.index')
            ->with('success', "Berhasil membuat {$created} timeslot baru. Total timeslot sekarang: " . \App\Models\Models\Timeslot::count());
    }
    
    public function prepareData(Request $request)
    {
        $request->validate([
            'level' => ['required', 'integer', 'min:1', 'max:4'],
            'semester_type' => ['required', 'in:ganjil,genap']
        ]);
        
        $level = $request->input('level');
        $semesterType = $request->input('semester_type');
        $targets = $semesterType === 'ganjil' ? [1, 3, 5, 7] : [2, 4, 6, 8];
        
        // Ambil data
        $courses = \App\Models\Models\Course::whereIn('semester', $targets)->get();
        $classes = \App\Models\Models\StudentClass::where('level', $level)->get();
        
        if ($courses->isEmpty() || $classes->isEmpty()) {
            return back()->with('error', 'Tidak ada mata kuliah atau kelas untuk level ini');
        }
        
        $createdCC = 0;
        $createdTA = 0;
        
        // Hitung beban mengajar per dosen untuk distribusi yang lebih baik
        $lecturerLoads = [];
        $lecturers = \App\Models\Models\Lecturer::all();
        foreach ($lecturers as $lecturer) {
            $lecturerLoads[$lecturer->id] = [
                'lecturer' => $lecturer,
                'current_assignments' => \App\Models\Models\TeachingAssignment::where('lecturer_id', $lecturer->id)->count(),
                'max_sks' => $this->getMaxSksForLecturer($lecturer),
                'current_sks' => 0, // Akan dihitung dari assignment yang sudah ada
            ];
            
            // Hitung SKS yang sudah ada
            $existingAssignments = \App\Models\Models\TeachingAssignment::where('lecturer_id', $lecturer->id)
                ->with('courseClass.course')
                ->get();
            foreach ($existingAssignments as $ta) {
                if ($ta->courseClass && $ta->courseClass->course) {
                    $lecturerLoads[$lecturer->id]['current_sks'] += $ta->courseClass->course->sks ?? 0;
                }
            }
        }
        
        // Buat CourseClass untuk setiap kombinasi
        foreach ($courses as $course) {
            foreach ($classes as $class) {
                $classCode = substr($class->name, -2); // Ambil 2 digit terakhir
                
                $courseClass = \App\Models\Models\CourseClass::firstOrCreate([
                    'course_id' => $course->id,
                    'class_id' => $class->id,
                    'class_code' => $classCode,
                ], [
                    'capacity' => 40,
                ]);
                
                if ($courseClass->wasRecentlyCreated) {
                    $createdCC++;
                }
                
                // Buat TeachingAssignment dengan distribusi beban yang lebih baik
                $lecturers = $course->lecturers;
                if ($lecturers->isNotEmpty()) {
                    // Pilih dosen yang masih bisa mengajar (belum mencapai SKS limit)
                    $availableLecturers = $lecturers->filter(function($lecturer) use ($lecturerLoads, $course) {
                        $load = $lecturerLoads[$lecturer->id] ?? null;
                        if (!$load) return false;
                        
                        $courseSks = $course->sks ?? 0;
                        $currentSks = $load['current_sks'];
                        $maxSks = $load['max_sks'];
                        
                        // Cek apakah masih bisa menambah SKS
                        return ($currentSks + $courseSks) <= $maxSks;
                    });
                    
                    // Jika tidak ada yang available, pilih yang beban paling sedikit
                    if ($availableLecturers->isEmpty()) {
                        $availableLecturers = $lecturers;
                    }
                    
                    // Pilih dosen dengan beban paling sedikit
                    $selectedLecturer = $availableLecturers->sortBy(function($lecturer) use ($lecturerLoads) {
                        $load = $lecturerLoads[$lecturer->id] ?? ['current_sks' => 999, 'current_assignments' => 999];
                        return ($load['current_sks'] * 10) + $load['current_assignments']; // Prioritas: SKS lebih penting
                    })->first();
                    
                    if ($selectedLecturer) {
                    $ta = \App\Models\Models\TeachingAssignment::firstOrCreate([
                            'lecturer_id' => $selectedLecturer->id,
                        'course_class_id' => $courseClass->id,
                    ], [
                        'hours_per_week' => $course->sks,
                    ]);
                    
                    if ($ta->wasRecentlyCreated) {
                        $createdTA++;
                            // Update load untuk dosen ini
                            $lecturerLoads[$selectedLecturer->id]['current_sks'] += $course->sks ?? 0;
                            $lecturerLoads[$selectedLecturer->id]['current_assignments']++;
                        }
                    }
                }
            }
        }
        
        return back()->with('success', "Berhasil membuat {$createdCC} CourseClass dan {$createdTA} TeachingAssignment untuk tingkat {$level} semester {$semesterType}!");
    }

    public function generate(Request $request, ConstraintScheduler $scheduler)
    {
        try {
            $request->validate([
                'semester_type' => ['required', 'in:ganjil,genap']
            ]);

            $semesterType = $request->input('semester_type');
            
            // Cek apakah ada TeachingAssignment
            $targets = $semesterType === 'ganjil' ? [1, 3, 5, 7] : [2, 4, 6, 8];
            $taCount = \App\Models\Models\TeachingAssignment::whereHas('courseClass.course', function($q) use ($targets) {
                $q->whereIn('semester', $targets);
            })->count();
            
            if ($taCount == 0) {
                return redirect()->route('admin.schedule.index')
                    ->with('error', "Tidak ada TeachingAssignment untuk semester {$semesterType}. Silakan buat TeachingAssignment terlebih dahulu atau klik Quick Prepare.");
            }
            
            $result = $scheduler->generate($semesterType);
            $result['semester_type'] = $semesterType;
            
            if ($result['ok']) {
                // Validasi jadwal yang baru dibuat
                try {
                    $validator = new ConstraintValidator();
                    $validation = $validator->validateAll();
                    $result['validation'] = $validation;
                    
                    if (!$validation['valid'] && $validation['violation_count'] > 0) {
                        // Ada violations, tambahkan warning
                        $result['warning'] = "Jadwal dibuat, tetapi ditemukan {$validation['violation_count']} pelanggaran constraint.";
                    }
                } catch (\Exception $e) {
                    // Validator error, log but don't fail
                    \Log::warning('Validator error: ' . $e->getMessage());
                }
                
                // Tentukan jenis pesan berdasarkan jumlah yang berhasil
                $successRate = $result['placed'] / $result['total_assignments'];
                
                if ($successRate >= 0.9) {
                    // 90%+ berhasil = success
                    $message = "Berhasil membuat jadwal ({$result['placed']} dari {$result['total_assignments']} penempatan).";
                if ($result['failed'] > 0) {
                    $message .= " {$result['failed']} penugasan tidak bisa ditempatkan karena constraint.";
                }
                return redirect()->route('admin.schedule.index')
                    ->with('result', $result)
                    ->with('success', $message);
                } elseif ($successRate >= 0.5) {
                    // 50-90% berhasil = warning (partial success)
                    $message = "Jadwal dibuat sebagian ({$result['placed']} dari {$result['total_assignments']} penempatan).";
                    if ($result['failed'] > 0) {
                        $message .= " {$result['failed']} penugasan tidak bisa ditempatkan karena constraint terlalu ketat atau tidak ada slot yang tersedia.";
                    }
                    if (isset($result['warning'])) {
                        $message .= " " . $result['warning'];
                    }
                    return redirect()->route('admin.schedule.index')
                        ->with('result', $result)
                        ->with('warning', $message);
                } else {
                    // <50% berhasil = error
                    $message = "Gagal menempatkan sebagian penugasan. Hanya {$result['placed']} dari {$result['total_assignments']} yang berhasil. ";
                    $message .= "ID gagal: " . ($result['total_assignments'] - $result['placed']) . " - Sebagian jadwal tetap disimpan.";
                    return redirect()->route('admin.schedule.index')
                        ->with('result', $result)
                        ->with('error', $message);
                }
            } else {
                $errorMessage = $result['message'] ?? 'Gagal membuat jadwal';
                
                // Tambahkan informasi diagnostic jika ada
                if (isset($result['diagnostic'])) {
                    $diagnostic = $result['diagnostic'];
                    if (isset($diagnostic['total_assignments'])) {
                        $errorMessage .= " (Total assignment: {$diagnostic['total_assignments']})";
                    }
                }
                
                // Tambahkan info ruangan dan timeslot jika ada
                if (isset($result['rooms_count']) && isset($result['timeslots_count'])) {
                    $errorMessage .= " | Ruangan: {$result['rooms_count']}, Timeslot: {$result['timeslots_count']}";
                }
                
                // Jika ada failed assignments, tampilkan info
                if (isset($result['failed']) && $result['failed'] > 0) {
                    $errorMessage .= " | {$result['failed']} assignment gagal ditempatkan.";
                }
                
                return redirect()->route('admin.schedule.index')
                    ->with('result', $result)
                    ->with('error', $errorMessage);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->route('admin.schedule.index')
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Exception $e) {
            \Log::error('Generate schedule error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->route('admin.schedule.index')
                ->with('error', 'Terjadi error saat generate jadwal: ' . $e->getMessage());
        }
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();
        return redirect()->route('admin.schedule.index')->with('success', 'Jadwal berhasil dihapus');
    }
}



