<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Models\Lecturer;
use App\Models\Models\CourseClass;
use App\Models\Models\TeachingAssignment;
use App\Models\Models\Course;

class GenerateTeachingAssignments extends Command
{
    protected $signature = 'teaching-assignment:generate 
                            {--semester= : Semester ganjil/genap}
                            {--course= : ID Course tertentu (optional)}
                            {--auto : Auto-assign berdasarkan course_lecturer}';

    protected $description = 'Generate TeachingAssignment untuk CourseClass yang belum ada assignment';

    public function handle()
    {
        $semesterType = $this->option('semester');
        $courseId = $this->option('course');
        $auto = $this->option('auto');

        if (!$semesterType) {
            $semesterType = $this->ask('Semester (ganjil/genap):', 'ganjil');
        }

        $targets = $semesterType === 'ganjil' ? [1, 3, 5, 7] : [2, 4, 6, 8];

        // Ambil CourseClass
        $courseClassesQuery = CourseClass::with(['course', 'studentClass'])
            ->whereHas('course', function ($q) use ($targets) {
                $q->whereIn('semester', $targets);
            });

        if ($courseId) {
            $courseClassesQuery->where('course_id', $courseId);
        }

        $courseClasses = $courseClassesQuery->get();

        if ($courseClasses->isEmpty()) {
            $this->error("Tidak ada CourseClass untuk semester ini!");
            return 1;
        }

        // Cek CourseClass yang belum punya assignment
        $courseClassesWithoutAssignment = $courseClasses->filter(function($cc) {
            return !TeachingAssignment::where('course_class_id', $cc->id)->exists();
        });

        $this->info("Total CourseClass: {$courseClasses->count()}");
        $this->info("CourseClass tanpa assignment: {$courseClassesWithoutAssignment->count()}");

        if ($courseClassesWithoutAssignment->isEmpty()) {
            $this->info("✅ Semua CourseClass sudah punya assignment!");
            return 0;
        }

        if ($auto) {
            // Auto-assign: ambil dari course_lecturer
            $this->info("\nMode: Auto-assign berdasarkan course_lecturer");
            $this->autoAssign($courseClassesWithoutAssignment);
        } else {
            // Manual: tanya untuk setiap CourseClass
            $this->info("\nMode: Manual assignment");
            $this->manualAssign($courseClassesWithoutAssignment);
        }

        return 0;
    }

    private function autoAssign($courseClasses)
    {
        $created = 0;
        $skipped = 0;

        foreach ($courseClasses as $courseClass) {
            $course = $courseClass->course;
            
            // Cari dosen yang bisa mengajar course ini
            $lecturers = $course->lecturers;
            
            if ($lecturers->isEmpty()) {
                $this->warn("⚠️ Course {$course->name} tidak punya dosen yang diassign");
                $skipped++;
                continue;
            }

            // Ambil dosen pertama (atau round-robin)
            $lecturer = $lecturers->first();

            // Cek apakah sudah ada
            $exists = TeachingAssignment::where('lecturer_id', $lecturer->id)
                ->where('course_class_id', $courseClass->id)
                ->exists();

            if (!$exists) {
                TeachingAssignment::create([
                    'lecturer_id' => $lecturer->id,
                    'course_class_id' => $courseClass->id,
                    'hours_per_week' => $course->sks,
                ]);
                $created++;
                $studentClassName = $courseClass->studentClass->name ?? $courseClass->class_code;
                $this->info("✅ {$lecturer->name} → {$course->name} - {$studentClassName}");
            } else {
                $skipped++;
            }
        }

        $this->info("\n✅ Berhasil membuat {$created} TeachingAssignment");
        if ($skipped > 0) {
            $this->warn("⚠️ {$skipped} sudah ada dan dilewati");
        }
    }

    private function manualAssign($courseClasses)
    {
        $created = 0;

        foreach ($courseClasses as $courseClass) {
            $course = $courseClass->course;
            $className = $courseClass->studentClass->name ?? $courseClass->class_code;

            $this->info("\n---");
            $this->info("Course: {$course->name}");
            $this->info("Kelas: {$className}");

            // Tampilkan dosen yang bisa mengajar
            $lecturers = $course->lecturers;
            if ($lecturers->isEmpty()) {
                $this->warn("⚠️ Course ini tidak punya dosen yang diassign, skip...");
                continue;
            }

            $this->info("Dosen yang tersedia:");
            $options = [];
            foreach ($lecturers as $idx => $lecturer) {
                $lecturerIndex = $idx + 1;
                $options[$lecturerIndex] = $lecturer->id;
                $this->info("  [{$lecturerIndex}] {$lecturer->name}");
            }
            $this->info("  [0] Skip");

            $choice = $this->ask('Pilih dosen (angka)', 1);

            if ($choice == 0) {
                continue;
            }

            if (!isset($options[$choice])) {
                $this->error("Pilihan tidak valid!");
                continue;
            }

            $lecturerId = $options[$choice];
            $lecturer = Lecturer::find($lecturerId);

            // Cek apakah sudah ada
            $exists = TeachingAssignment::where('lecturer_id', $lecturerId)
                ->where('course_class_id', $courseClass->id)
                ->exists();

            if (!$exists) {
                TeachingAssignment::create([
                    'lecturer_id' => $lecturerId,
                    'course_class_id' => $courseClass->id,
                    'hours_per_week' => $course->sks,
                ]);
                $created++;
                $this->info("✅ Assignment dibuat!");
            } else {
                $this->warn("⚠️ Assignment sudah ada");
            }
        }

        $this->info("\n✅ Berhasil membuat {$created} TeachingAssignment");
    }
}