<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Schedule;
use App\Services\Scheduler\ConstraintScheduler;
use App\Services\Scheduler\ConstraintValidator;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index()
    {
        // Ambil data untuk diagnostic
        $teachingAssignments = \App\Models\Models\TeachingAssignment::with([
            'courseClass.course',
            'courseClass.studentClass'
        ])->whereHas('courseClass.course', function($q) {
            $q->whereIn('semester', [1, 3, 5, 7]); // semester ganjil
        })->get();
        
        $courseClassesCount = \App\Models\Models\CourseClass::whereHas('course', function($q) {
            $q->whereIn('semester', [1, 3, 5, 7]);
        })->count();
        
        $studentClassesLevel1 = \App\Models\Models\StudentClass::where('level', 1)->count();
        
        return view('admin.schedule.index', compact('teachingAssignments', 'courseClassesCount', 'studentClassesLevel1'));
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
                
                // Buat TeachingAssignment otomatis jika belum ada (ambil dosen pertama dari course_lecturer)
                $lecturers = $course->lecturers;
                if ($lecturers->isNotEmpty()) {
                    $lecturer = $lecturers->first();
                    
                    $ta = \App\Models\Models\TeachingAssignment::firstOrCreate([
                        'lecturer_id' => $lecturer->id,
                        'course_class_id' => $courseClass->id,
                    ], [
                        'hours_per_week' => $course->sks,
                    ]);
                    
                    if ($ta->wasRecentlyCreated) {
                        $createdTA++;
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
                
                $message = "Berhasil membuat jadwal ({$result['placed']} penempatan).";
                if (isset($result['warning'])) {
                    $message .= " " . $result['warning'];
                }
                if ($result['failed'] > 0) {
                    $message .= " {$result['failed']} penugasan tidak bisa ditempatkan karena constraint.";
                }
                return redirect()->route('admin.schedule.index')
                    ->with('result', $result)
                    ->with('success', $message);
            } else {
                $errorMessage = $result['message'] ?? 'Gagal membuat jadwal';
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



