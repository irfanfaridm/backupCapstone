<?php

namespace App\Services\Scheduler;

use App\Models\Models\Lecturer;
use App\Models\Models\Room;
use App\Models\Models\Timeslot;
use App\Models\Models\TeachingAssignment;
use App\Models\Models\Schedule;

class ConstraintScheduler
{
    // Aturan penjadwalan perkuliahan
    private $lecturerConstraints = [
        'tetap' => [
            'max_sks' => 12,
            'max_courses' => 3,
            'max_classes_per_day' => 3,
            'avoid_friday_morning' => true
        ],
        'lb' => [
            'max_sks' => 18,
            'max_courses' => 3,
            'max_classes_per_day' => 3,
            'preferred_days' => ['Thu', 'Fri', 'Sat']
        ]
    ];

    private $structuralConstraints = [
        'dekan_wadek' => ['max_sks' => 6],
        'kaprodi_sekprodi_kaur' => ['max_sks' => 9],
        'blocked_times' => [
            'Mon' => ['13:30:00-16:30:00'], // Rapat Koordinasi Akademik
            'Tue' => ['08:00:00-17:00:00'], // Rapat Pimpinan Khusus Dekan
            'Wed' => ['08:00:00-17:00:00']  // Rapat Koordinasi Fakultas
        ]
    ];

    private $buildingConstraints = [
        'GKU' => ['priority_levels' => [1], 'international_floors' => [8, 9]],
        'TULT' => ['priority_levels' => [2, 3], 'priority_floors' => [9, 15]],
        'B' => ['priority_levels' => [4]]
    ];

    private $timeConstraints = [
        'avoid_break_time' => ['11:30:00-13:00:00'],
        'avoid_friday_morning' => ['08:00:00-12:00:00']
    ];

    private $studentConstraints = [
        'max_classes_per_day' => 3,
        'min_break_different_building' => 30, // menit
        'min_break_same_building' => 15, // menit
        'avoid_saturday_level_1' => true
    ];
    public function generate($semesterType = null): array
    {
        $query = TeachingAssignment::with(['courseClass.course','courseClass.studentClass','lecturer']);
        
        // Filter berdasarkan semester jika dipilih
        if ($semesterType) {
            if ($semesterType === 'ganjil') {
                $query->whereHas('courseClass.course', function($q) {
                    $q->whereIn('semester', [1, 3, 5, 7]);
                });
            } elseif ($semesterType === 'genap') {
                $query->whereHas('courseClass.course', function($q) {
                    $q->whereIn('semester', [2, 4, 6, 8]);
                });
            }
        }
        
        $assignments = $query->get();
        $rooms = Room::with('building')->get();
        $timeslots = Timeslot::orderBy('day')->orderBy('start_time')->get();

        $result = [];
        $roomBusy = [];
        $lecturerBusy = [];
        $classBusy = [];
        $lecturerDailyClasses = [];
        $classDailyClasses = [];

        foreach ($assignments as $assignment) {
            $placed = false;
            
            // Urutkan timeslots berdasarkan prioritas gedung
            $sortedTimeslots = $this->sortTimeslotsByPriority($timeslots, $assignment, $rooms);
            
            foreach ($sortedTimeslots as $timeslot) {
                if (!$this->lecturerAvailable($assignment->lecturer, $timeslot, $lecturerBusy, $lecturerDailyClasses)) {
                    continue;
                }
                
                // Urutkan rooms berdasarkan prioritas untuk kelas
                $sortedRooms = $this->sortRoomsByPriority($rooms, $assignment);
                
                foreach ($sortedRooms as $room) {
                    if ($this->canPlace($assignment, $room, $timeslot, $roomBusy, $lecturerBusy, $classBusy, $classDailyClasses)) {
                        $result[] = [
                            'teaching_assignment_id' => $assignment->id,
                            'room_id' => $room->id,
                            'timeslot_id' => $timeslot->id,
                        ];
                        
                        // Update tracking arrays
                        $roomBusy[$room->id][$timeslot->id] = true;
                        $lecturerBusy[$assignment->lecturer_id][$timeslot->id] = true;
                        
                        // Track kelas yang sibuk jika ada
                        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
                            $classBusy[$assignment->courseClass->studentClass->id][$timeslot->id] = true;
                        }
                        
                        // Track jumlah kelas per hari
                        $day = $timeslot->day;
                        $lecturerDailyClasses[$assignment->lecturer_id][$day] = 
                            ($lecturerDailyClasses[$assignment->lecturer_id][$day] ?? 0) + 1;
                            
                        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
                            $classDailyClasses[$assignment->courseClass->studentClass->id][$day] = 
                                ($classDailyClasses[$assignment->courseClass->studentClass->id][$day] ?? 0) + 1;
                        }
                        
                        $placed = true;
                        break 2;
                    }
                }
            }
            if (!$placed) {
                return ['ok' => false, 'placements' => $result, 'failed_assignment_id' => $assignment->id];
            }
        }

        Schedule::query()->delete();
        foreach ($result as $row) {
            Schedule::create($row);
        }

        return ['ok' => true, 'placements' => $result];
    }

    private function canPlace($assignment, Room $room, Timeslot $timeslot, array $roomBusy, array $lecturerBusy, array $classBusy, array $classDailyClasses): bool
    {
        // Basic constraints
        if (!empty($roomBusy[$room->id][$timeslot->id])) return false;
        if (!empty($lecturerBusy[$assignment->lecturer_id][$timeslot->id])) return false;
        
        // Cek apakah kelas sudah sibuk di timeslot ini
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $classId = $assignment->courseClass->studentClass->id;
            if (!empty($classBusy[$classId][$timeslot->id])) return false;
            
            // Cek maksimal 3 kelas per hari untuk mahasiswa
            $day = $timeslot->day;
            $dailyClasses = $classDailyClasses[$classId][$day] ?? 0;
            if ($dailyClasses >= $this->studentConstraints['max_classes_per_day']) return false;
            
            // Cek tingkat 1 tidak boleh di Sabtu
            if ($this->studentConstraints['avoid_saturday_level_1'] && 
                $assignment->courseClass->studentClass->level == 1 && 
                $day === 'Sat') return false;
        }
        
        // Cek jam istirahat (11:30-13:00)
        if ($this->isBreakTime($timeslot)) return false;
        
        // Cek Jumat pagi untuk dosen tetap
        if ($this->isFridayMorning($timeslot) && $this->isLecturerTetap($assignment->lecturer)) return false;
        
        return true;
    }

    private function lecturerAvailable(Lecturer $lecturer, Timeslot $timeslot, array $lecturerBusy, array $lecturerDailyClasses): bool
    {
        // Cek apakah dosen sudah sibuk di timeslot ini
        if (!empty($lecturerBusy[$lecturer->id][$timeslot->id])) return false;
        
        // Cek maksimal 3 kelas per hari untuk dosen
        $day = $timeslot->day;
        $dailyClasses = $lecturerDailyClasses[$lecturer->id][$day] ?? 0;
        if ($dailyClasses >= $this->lecturerConstraints['tetap']['max_classes_per_day']) return false;
        
        // Cek waktu yang diblokir untuk struktural
        if ($this->isStructuralBlockedTime($timeslot)) return false;
        
        return true;
    }

    private function sortTimeslotsByPriority($timeslots, $assignment, $rooms)
    {
        return $timeslots->sortBy(function($timeslot) use ($assignment) {
            $priority = 0;
            
            // Prioritas berdasarkan hari untuk dosen LB
            if ($this->isLecturerLB($assignment->lecturer)) {
                $preferredDays = $this->lecturerConstraints['lb']['preferred_days'];
                if (in_array($timeslot->day, $preferredDays)) {
                    $priority -= 10;
                }
            }
            
            // Hindari Jumat pagi untuk dosen tetap
            if ($this->isLecturerTetap($assignment->lecturer) && $this->isFridayMorning($timeslot)) {
                $priority += 100;
            }
            
            // Hindari jam istirahat
            if ($this->isBreakTime($timeslot)) {
                $priority += 50;
            }
            
            return $priority;
        });
    }

    private function sortRoomsByPriority($rooms, $assignment)
    {
        return $rooms->sortBy(function($room) use ($assignment) {
            $priority = 0;
            
            if ($assignment->courseClass && $assignment->courseClass->studentClass) {
                $level = $assignment->courseClass->studentClass->level;
                $buildingCode = $room->building->code;
                
                // Prioritas gedung berdasarkan tingkat
                if (isset($this->buildingConstraints[$buildingCode])) {
                    $constraint = $this->buildingConstraints[$buildingCode];
                    if (in_array($level, $constraint['priority_levels'])) {
                        $priority -= 20; // Prioritas tinggi
                    } else {
                        $priority += 10; // Prioritas rendah
                    }
                }
            }
            
            return $priority;
        });
    }

    private function isBreakTime($timeslot): bool
    {
        $startTime = $timeslot->start_time;
        $endTime = $timeslot->end_time;
        
        foreach ($this->timeConstraints['avoid_break_time'] as $breakTime) {
            list($breakStart, $breakEnd) = explode('-', $breakTime);
            if ($startTime >= $breakStart && $endTime <= $breakEnd) {
                return true;
            }
        }
        
        return false;
    }

    private function isFridayMorning($timeslot): bool
    {
        if ($timeslot->day !== 'Fri') return false;
        
        $startTime = $timeslot->start_time;
        $endTime = $timeslot->end_time;
        
        foreach ($this->timeConstraints['avoid_friday_morning'] as $blockedTime) {
            list($blockedStart, $blockedEnd) = explode('-', $blockedTime);
            if ($startTime >= $blockedStart && $endTime <= $blockedEnd) {
                return true;
            }
        }
        
        return false;
    }

    private function isStructuralBlockedTime($timeslot): bool
    {
        $day = $timeslot->day;
        $startTime = $timeslot->start_time;
        $endTime = $timeslot->end_time;
        
        if (isset($this->structuralConstraints['blocked_times'][$day])) {
            foreach ($this->structuralConstraints['blocked_times'][$day] as $blockedTime) {
                list($blockedStart, $blockedEnd) = explode('-', $blockedTime);
                if ($startTime >= $blockedStart && $endTime <= $blockedEnd) {
                    return true;
                }
            }
        }
        
        return false;
    }

    private function isLecturerTetap($lecturer): bool
    {
        // Asumsi: jika tidak ada field status, anggap sebagai dosen tetap
        // Anda bisa menyesuaikan logika ini berdasarkan struktur database
        return true; // Untuk sementara, anggap semua dosen tetap
    }

    private function isLecturerLB($lecturer): bool
    {
        // Asumsi: jika tidak ada field status, anggap sebagai dosen tetap
        // Anda bisa menyesuaikan logika ini berdasarkan struktur database
        return false; // Untuk sementara, anggap semua dosen tetap
    }
}



