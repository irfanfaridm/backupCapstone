<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Models\Building;
use App\Models\Models\Timeslot;
use App\Models\Models\Course;
use App\Models\Models\CourseClass;
use App\Models\Models\Lecturer;
use App\Models\Models\TeachingAssignment;
use App\Models\Models\Room;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed initial admin and dosen users
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'dosen@example.com'],
            [
                'name' => 'Dosen Tetap',
                'password' => bcrypt('password'),
                'role' => 'dosen',
            ]
        );

        // Seed default buildings
        $buildings = [
            ['code' => 'TULT', 'name' => 'TULT'],
            ['code' => 'GKU', 'name' => 'GKU'],
            ['code' => 'GB', 'name' => 'Gedung B'],
        ];

        foreach ($buildings as $b) {
            Building::query()->updateOrCreate(
                ['code' => $b['code']],
                ['name' => $b['name']]
            );
        }

        // Seed default timeslots (Mon-Fri, 5 slots/day: 08:00-09:40, 10:00-11:40, 12:30-14:10, 14:30-16:10, 16:30-18:10)
        $days = ['Mon','Tue','Wed','Thu','Fri'];
        $blocks = [
            ['08:00','09:40'],
            ['10:00','11:40'],
            ['12:30','14:10'],
            ['14:30','16:10'],
            ['16:30','18:10'],
        ];
        foreach ($days as $d) {
            foreach ($blocks as $b) {
                Timeslot::query()->updateOrCreate(
                    ['day' => $d, 'start_time' => $b[0], 'end_time' => $b[1]],
                    []
                );
            }
        }

        // DEMO data to enable schedule generation quickly
        // 1) Ensure at least one room exists
        $gku = Building::query()->firstOrCreate(['code' => 'GKU'], ['name' => 'GKU']);
        Room::query()->firstOrCreate(['building_id' => $gku->id, 'code' => '101'], ['capacity' => 40]);

        // 2) For each course, ensure a default class 'A'
        $courses = Course::query()->get();
        foreach ($courses as $course) {
            CourseClass::query()->firstOrCreate([
                'course_id' => $course->id,
                'class_code' => 'A',
            ], [
                'capacity' => 40,
            ]);
        }

        // 3) Create teaching assignments pairing lecturers to course classes (round-robin)
        $lecturers = Lecturer::query()->get();
        $classes = CourseClass::query()->orderBy('course_id')->get();
        if ($lecturers->count() > 0 && $classes->count() > 0) {
            $i = 0;
            foreach ($classes as $cc) {
                $lecturer = $lecturers[$i % $lecturers->count()];
                TeachingAssignment::query()->firstOrCreate([
                    'lecturer_id' => $lecturer->id,
                    'course_class_id' => $cc->id,
                ], [
                    'hours_per_week' => 2,
                ]);
                $i++;
            }
        }
    }
}
