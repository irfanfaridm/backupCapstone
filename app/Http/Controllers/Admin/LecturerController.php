<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Lecturer;
use Illuminate\Http\Request;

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
}
