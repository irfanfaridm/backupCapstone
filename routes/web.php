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
    Route::get('/dashboard', function () { return ['ok' => true]; });

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index']);

        // CRUD Admin
        Route::resource('/admin/lecturers', \App\Http\Controllers\Admin\LecturerController::class)->names('admin.lecturers');
        Route::resource('/admin/courses', \App\Http\Controllers\Admin\CourseController::class)->names('admin.courses');
        Route::resource('/admin/rooms', \App\Http\Controllers\Admin\RoomController::class)->names('admin.rooms');
        Route::resource('/admin/classes', \App\Http\Controllers\Admin\ClassController::class)->names('admin.classes');

        // Scheduling
        Route::get('/admin/schedule', [\App\Http\Controllers\Admin\ScheduleController::class,'index'])->name('admin.schedule.index');
        Route::post('/admin/schedule/generate', [\App\Http\Controllers\Admin\ScheduleController::class,'generate'])->name('admin.schedule.generate');
        Route::delete('/admin/schedule/{schedule}', [\App\Http\Controllers\Admin\ScheduleController::class,'destroy'])->name('admin.schedule.destroy');
    });

    Route::middleware('role:dosen')->group(function () {
        Route::get('/dosen', function () { return ['role' => 'dosen']; });
    });
});

require __DIR__.'/auth.php';
