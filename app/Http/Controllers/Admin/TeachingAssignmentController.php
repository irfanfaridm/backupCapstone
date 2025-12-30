<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\TeachingAssignment;
use App\Models\Models\Lecturer;
use App\Models\Models\CourseClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeachingAssignmentController extends Controller
{
    public function index()
    {
        $assignments = TeachingAssignment::with([
            'lecturer:id,name,kode_dosen',
            'courseClass:id,course_id,class_id,class_code',
            'courseClass.course:id,name,code',
            'courseClass.studentClass:id,name,level'
        ])->orderByDesc('id')
            ->paginate(15);
        
        // Hitung berapa banyak penugasan yang bisa di-generate (optimasi dengan query langsung)
        $potentialAssignments = \DB::table('course_lecturer')
            ->join('course_classes', 'course_lecturer.course_id', '=', 'course_classes.course_id')
            ->leftJoin('teaching_assignments', function($join) {
                $join->on('course_lecturer.lecturer_id', '=', 'teaching_assignments.lecturer_id')
                     ->on('course_classes.id', '=', 'teaching_assignments.course_class_id');
            })
            ->whereNull('teaching_assignments.id')
            ->count();
        
        return view('admin.teaching-assignments.index', compact('assignments', 'potentialAssignments'));
    }
    
    public function generateFromLecturers()
    {
        $lecturers = Lecturer::with('courses')->get();
        $courseClasses = CourseClass::with('course')->get();
        $created = 0;
        $skipped = 0;
        
        foreach ($lecturers as $lecturer) {
            foreach ($lecturer->courses as $course) {
                $matchingClasses = $courseClasses->where('course_id', $course->id);
                
                foreach ($matchingClasses as $courseClass) {
                    // Cek apakah sudah ada
                    $exists = TeachingAssignment::where('lecturer_id', $lecturer->id)
                        ->where('course_class_id', $courseClass->id)
                        ->exists();
                    
                    if (!$exists) {
                        TeachingAssignment::create([
                            'lecturer_id' => $lecturer->id,
                            'course_class_id' => $courseClass->id,
                            'hours_per_week' => null,
                        ]);
                        $created++;
                    } else {
                        $skipped++;
                    }
                }
            }
        }
        
        return redirect()->route('admin.teaching-assignments.index')
            ->with('success', "Berhasil membuat {$created} penugasan. {$skipped} penugasan sudah ada dan dilewati.");
    }

    public function create()
    {
        $lecturers = Lecturer::select('id', 'name', 'kode_dosen')->orderBy('name')->get();
        $courseClasses = CourseClass::with([
            'course:id,name,code',
            'studentClass:id,name,level'
        ])->select('id', 'course_id', 'class_id', 'class_code')
            ->orderBy('course_id')
            ->get();
        return view('admin.teaching-assignments.create', compact('lecturers', 'courseClasses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'lecturer_id' => ['required', 'exists:lecturers,id'],
            'course_class_id' => ['required', 'exists:course_classes,id'],
            'hours_per_week' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        // Cek apakah sudah ada assignment yang sama
        $exists = TeachingAssignment::where('lecturer_id', $validated['lecturer_id'])
            ->where('course_class_id', $validated['course_class_id'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['course_class_id' => 'Assignment untuk kombinasi dosen dan kelas ini sudah ada.'])->withInput();
        }

        TeachingAssignment::create($validated);
        return redirect()->route('admin.teaching-assignments.index')
            ->with('success', 'Teaching assignment berhasil ditambahkan');
    }

    public function edit(TeachingAssignment $teachingAssignment)
    {
        $lecturers = Lecturer::select('id', 'name', 'kode_dosen')->orderBy('name')->get();
        $courseClasses = CourseClass::with([
            'course:id,name,code',
            'studentClass:id,name,level'
        ])->select('id', 'course_id', 'class_id', 'class_code')
            ->orderBy('course_id')
            ->get();
        return view('admin.teaching-assignments.edit', compact('teachingAssignment', 'lecturers', 'courseClasses'));
    }

    public function update(Request $request, TeachingAssignment $teachingAssignment)
    {
        $validated = $request->validate([
            'lecturer_id' => ['required', 'exists:lecturers,id'],
            'course_class_id' => ['required', 'exists:course_classes,id'],
            'hours_per_week' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        // Cek apakah sudah ada assignment yang sama (kecuali yang sedang diedit)
        $exists = TeachingAssignment::where('lecturer_id', $validated['lecturer_id'])
            ->where('course_class_id', $validated['course_class_id'])
            ->where('id', '!=', $teachingAssignment->id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['course_class_id' => 'Assignment untuk kombinasi dosen dan kelas ini sudah ada.'])->withInput();
        }

        $teachingAssignment->update($validated);
        return redirect()->route('admin.teaching-assignments.index')
            ->with('success', 'Teaching assignment berhasil diperbarui');
    }

    public function destroy(TeachingAssignment $teachingAssignment)
    {
        $teachingAssignment->delete();
        return redirect()->route('admin.teaching-assignments.index')
            ->with('success', 'Teaching assignment berhasil dihapus');
    }
}
