<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Models\Course;
use App\Models\Models\StudentClass;
use App\Models\Models\CourseClass;

class GenerateCourseClasses extends Command
{
    protected $signature = 'course-class:generate 
                            {--level= : Level kelas (1-4)}
                            {--semester= : Semester ganjil/genap}
                            {--course= : ID Course tertentu (optional)}';

    protected $description = 'Generate CourseClass untuk semua kelas di tingkat tertentu';

    public function handle()
    {
        $level = $this->option('level');
        $semesterType = $this->option('semester');
        $courseId = $this->option('course');

        if (!$level) {
            $level = $this->ask('Masukkan level kelas (1-4):', 1);
        }

        // Tentukan semester berdasarkan level
        if (!$semesterType) {
            $targets = $this->ask('Semester (ganjil/genap):', 'ganjil');
            $semesterType = $targets === 'ganjil' ? 'ganjil' : 'genap';
        }

        $targets = $semesterType === 'ganjil' ? [1, 3, 5, 7] : [2, 4, 6, 8];

        // Ambil courses
        $coursesQuery = Course::whereIn('semester', $targets);
        if ($courseId) {
            $coursesQuery->where('id', $courseId);
        }
        $courses = $coursesQuery->get();

        if ($courses->isEmpty()) {
            $this->error("Tidak ada mata kuliah untuk semester ini!");
            return 1;
        }

        // Ambil kelas
        $classes = StudentClass::where('level', $level)->get();

        if ($classes->isEmpty()) {
            $this->error("Tidak ada kelas untuk tingkat {$level}!");
            return 1;
        }

        $this->info("Mata kuliah: {$courses->count()}");
        $this->info("Kelas: {$classes->count()}");
        $this->info("Total CourseClass yang akan dibuat: " . ($courses->count() * $classes->count()));

        if (!$this->confirm('Lanjutkan?', true)) {
            return 0;
        }

        $created = 0;
        $existing = 0;

        foreach ($courses as $course) {
            foreach ($classes as $class) {
                // Buat class_code dari nama kelas (ambil 2 digit terakhir)
                $classCode = substr($class->name, -2);
                
                $courseClass = CourseClass::firstOrCreate([
                    'course_id' => $course->id,
                    'class_id' => $class->id,
                    'class_code' => $classCode,
                ], [
                    'capacity' => 40,
                ]);

                if ($courseClass->wasRecentlyCreated) {
                    $created++;
                } else {
                    $existing++;
                }
            }
        }

        $this->info("✅ Berhasil membuat {$created} CourseClass baru");
        if ($existing > 0) {
            $this->warn("⚠️ {$existing} CourseClass sudah ada dan dilewati");
        }

        return 0;
    }
}

