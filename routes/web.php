<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Admin Login (web form)
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [\App\Http\Controllers\Auth\AdminLoginController::class, 'create'])->name('admin.login.form');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        if ($user && $user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        return ['ok' => true];
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index']);

        // CRUD Admin
        Route::resource('/admin/lecturers', \App\Http\Controllers\Admin\LecturerController::class)->names('admin.lecturers');
        Route::post('/admin/lecturers/import', [\App\Http\Controllers\Admin\LecturerController::class, 'import'])->name('admin.lecturers.import');
        Route::resource('/admin/courses', \App\Http\Controllers\Admin\CourseController::class)->names('admin.courses');
        Route::post('/admin/courses/import', [\App\Http\Controllers\Admin\CourseController::class, 'import'])->name('admin.courses.import');
        Route::resource('/admin/rooms', \App\Http\Controllers\Admin\RoomController::class)->names('admin.rooms');
        Route::post('/admin/rooms/import', [\App\Http\Controllers\Admin\RoomController::class, 'import'])->name('admin.rooms.import');
        Route::resource('/admin/classes', \App\Http\Controllers\Admin\ClassController::class)->names('admin.classes');
        Route::post('/admin/classes/import', [\App\Http\Controllers\Admin\ClassController::class, 'import'])->name('admin.classes.import');
        Route::resource('/admin/teaching-assignments', \App\Http\Controllers\Admin\TeachingAssignmentController::class)->names('admin.teaching-assignments');
        Route::post('/admin/teaching-assignments/generate', [\App\Http\Controllers\Admin\TeachingAssignmentController::class, 'generateFromLecturers'])->name('admin.teaching-assignments.generate');
        Route::view('/admin/rules', 'admin.rules')->name('admin.rules');

        // Scheduling
        Route::get('/admin/schedule', [\App\Http\Controllers\Admin\ScheduleController::class,'index'])->name('admin.schedule.index');
        Route::post('/admin/schedule/generate', [\App\Http\Controllers\Admin\ScheduleController::class,'generate'])->name('admin.schedule.generate');
        Route::post('/admin/schedule/prepare', [\App\Http\Controllers\Admin\ScheduleController::class,'prepareData'])->name('admin.schedule.prepare');
        Route::post('/admin/schedule/create-timeslots', [\App\Http\Controllers\Admin\ScheduleController::class,'createTimeslots'])->name('admin.schedule.create-timeslots');
        Route::delete('/admin/schedule/{schedule}', [\App\Http\Controllers\Admin\ScheduleController::class,'destroy'])->name('admin.schedule.destroy');
    });

    Route::middleware('role:dosen')->group(function () {
        Route::get('/dosen', function () { return ['role' => 'dosen']; });
    });
});

require __DIR__.'/auth.php';
