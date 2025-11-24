<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::orderBy('name')->paginate(10);
        return view('admin.courses.index', compact('courses'));
    }

    public function create()
    {
        return view('admin.courses.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required','string','max:50','unique:courses,code'],
            'name' => ['required','string','max:150'],
            'sks' => ['required','integer','min:1','max:6'],
            'semester' => ['required','integer','min:1','max:8'],
        ]);

        Course::create($validated);
        return redirect()->route('admin.courses.index')->with('success','Mata kuliah ditambahkan');
    }

    public function edit(Course $course)
    {
        return view('admin.courses.edit', compact('course'));
    }

    public function update(Request $request, Course $course)
    {
        $validated = $request->validate([
            'code' => ['required','string','max:50','unique:courses,code,'.$course->id],
            'name' => ['required','string','max:150'],
            'sks' => ['required','integer','min:1','max:6'],
            'semester' => ['required','integer','min:1','max:8'],
        ]);

        $course->update($validated);
        return redirect()->route('admin.courses.index')->with('success','Mata kuliah diperbarui');
    }

    public function destroy(Course $course)
    {
        $course->delete();
        return redirect()->route('admin.courses.index')->with('success','Mata kuliah dihapus');
    }
}
