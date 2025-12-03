<?php

namespace App\Services\Scheduler;

use App\Models\Models\Schedule;
use App\Models\Models\Lecturer;
use App\Models\Models\CourseClass;
use App\Models\Models\Room;
use App\Models\Models\Timeslot;

/**
 * ConstraintValidator - Validator komprehensif untuk semua aturan penjadwalan
 * 
 * Class ini melakukan validasi menyeluruh terhadap jadwal yang sudah dibuat
 * untuk memastikan semua constraint dipenuhi.
 */
class ConstraintValidator
{
    private $violations = [];
    private $schedules;
    private $travelTime = [
        'GKU' => ['TULT' => 10, 'B' => 15, 'GB' => 15],
        'TULT' => ['GKU' => 10, 'B' => 12, 'GB' => 12],
        'B' => ['GKU' => 15, 'TULT' => 12, 'GB' => 5],
        'GB' => ['GKU' => 15, 'TULT' => 12, 'B' => 5],
    ];

    public function __construct()
    {
        $this->schedules = Schedule::with([
            'lecturer',
            'courseClass.course',
            'courseClass.studentClass',
            'room.building',
            'timeslot'
        ])->get();
    }

    /**
     * Validasi semua constraint
     */
    public function validateAll(): array
    {
        $this->violations = [];

        $this->validateRoomConflicts();
        $this->validateLecturerConflicts();
        $this->validateClassConflicts();
        $this->validateLecturerSks();
        $this->validateLecturerCourses();
        $this->validateLecturerDailyLoad();
        $this->validateStructuralLecturerConstraints();
        $this->validateTetapLecturerConstraints();
        $this->validateLbLecturerConstraints();
        $this->validateClassDailyLoad();
        $this->validateBuildingGaps();
        $this->validateBreakTime();
        $this->validateLevel1Saturday();
        $this->validateRoomLevelPreference();

        return [
            'valid' => empty($this->violations),
            'violations' => $this->violations,
            'violation_count' => count($this->violations),
        ];
    }

    /**
     * Validasi bentrok ruangan (2 jadwal tidak boleh di ruangan dan waktu yang sama)
     */
    private function validateRoomConflicts(): void
    {
        $roomTimeSlots = [];
        
        foreach ($this->schedules as $schedule) {
            $key = "{$schedule->room_id}_{$schedule->timeslot_id}";
            
            if (isset($roomTimeSlots[$key])) {
                $this->violations[] = [
                    'type' => 'room_conflict',
                    'severity' => 'critical',
                    'message' => "Bentrok ruangan: {$schedule->room->code} pada " .
                                "{$schedule->timeslot->day} {$schedule->timeslot->start_time}",
                    'schedule_ids' => [$roomTimeSlots[$key]->id, $schedule->id],
                ];
            }
            
            $roomTimeSlots[$key] = $schedule;
        }
    }

    /**
     * Validasi bentrok dosen (1 dosen tidak boleh mengajar 2 kelas di waktu bersamaan)
     */
    private function validateLecturerConflicts(): void
    {
        $lecturerTimeSlots = [];
        
        foreach ($this->schedules as $schedule) {
            $key = "{$schedule->lecturer_id}_{$schedule->timeslot_id}";
            
            if (isset($lecturerTimeSlots[$key])) {
                $lecturer = $schedule->lecturer;
                $timeslot = $schedule->timeslot;
                $this->violations[] = [
                    'type' => 'lecturer_conflict',
                    'severity' => 'critical',
                    'message' => "Dosen {$lecturer->name} memiliki 2 jadwal pada " .
                                "{$timeslot->day} {$timeslot->start_time}",
                    'schedule_ids' => [$lecturerTimeSlots[$key]->id, $schedule->id],
                ];
            }
            
            $lecturerTimeSlots[$key] = $schedule;
        }
    }

    /**
     * Validasi bentrok kelas (1 kelas tidak boleh mengambil 2 mata kuliah di waktu bersamaan)
     */
    private function validateClassConflicts(): void
    {
        $classTimeSlots = [];
        
        foreach ($this->schedules as $schedule) {
            if (!$schedule->courseClass || !$schedule->courseClass->studentClass) {
                continue;
            }
            
            $classId = $schedule->courseClass->studentClass->id;
            $key = "{$classId}_{$schedule->timeslot_id}";
            
            if (isset($classTimeSlots[$key])) {
                $studentClass = $schedule->courseClass->studentClass;
                $timeslot = $schedule->timeslot;
                $this->violations[] = [
                    'type' => 'class_conflict',
                    'severity' => 'critical',
                    'message' => "Kelas {$studentClass->name} memiliki 2 mata kuliah pada " .
                                "{$timeslot->day} {$timeslot->start_time}",
                    'schedule_ids' => [$classTimeSlots[$key]->id, $schedule->id],
                ];
            }
            
            $classTimeSlots[$key] = $schedule;
        }
    }

    /**
     * Validasi SKS dosen (tidak boleh melebihi batas maksimal)
     */
    private function validateLecturerSks(): void
    {
        $lecturerSks = [];
        
        foreach ($this->schedules as $schedule) {
            $lecturerId = $schedule->lecturer_id;
            $sks = $schedule->courseClass->course->sks ?? 0;
            
            $lecturerSks[$lecturerId] = ($lecturerSks[$lecturerId] ?? 0) + $sks;
        }
        
        foreach ($lecturerSks as $lecturerId => $totalSks) {
            $lecturer = Lecturer::find($lecturerId);
            if (!$lecturer) continue;
            
            $maxSks = $this->getMaxSksForLecturer($lecturer);
            
            if ($totalSks > $maxSks) {
                $this->violations[] = [
                    'type' => 'lecturer_sks_exceeded',
                    'severity' => 'critical',
                    'message' => "Dosen {$lecturer->name} memiliki {$totalSks} SKS, melebihi batas {$maxSks} SKS",
                    'lecturer_id' => $lecturerId,
                    'current_sks' => $totalSks,
                    'max_sks' => $maxSks,
                ];
            }
        }
    }

    /**
     * Validasi jumlah mata kuliah berbeda per dosen
     */
    private function validateLecturerCourses(): void
    {
        $lecturerCourses = [];
        
        foreach ($this->schedules as $schedule) {
            $lecturerId = $schedule->lecturer_id;
            $courseId = $schedule->courseClass->course_id ?? null;
            
            if ($courseId) {
                $lecturerCourses[$lecturerId][$courseId] = true;
            }
        }
        
        foreach ($lecturerCourses as $lecturerId => $courses) {
            $lecturer = Lecturer::find($lecturerId);
            if (!$lecturer) continue;
            
            $maxCourses = $this->getMaxCoursesForLecturer($lecturer);
            $courseCount = count($courses);
            
            if ($courseCount > $maxCourses) {
                $this->violations[] = [
                    'type' => 'lecturer_courses_exceeded',
                    'severity' => 'critical',
                    'message' => "Dosen {$lecturer->name} mengajar {$courseCount} mata kuliah berbeda, " .
                                "melebihi batas {$maxCourses}",
                    'lecturer_id' => $lecturerId,
                    'current_courses' => $courseCount,
                    'max_courses' => $maxCourses,
                ];
            }
        }
    }

    /**
     * Validasi jumlah kelas per hari per dosen
     */
    private function validateLecturerDailyLoad(): void
    {
        $lecturerDaily = [];
        
        foreach ($this->schedules as $schedule) {
            $key = "{$schedule->lecturer_id}_{$schedule->timeslot->day}";
            $lecturerDaily[$key] = ($lecturerDaily[$key] ?? 0) + 1;
        }
        
        foreach ($lecturerDaily as $key => $count) {
            [$lecturerId, $day] = explode('_', $key, 2);
            $lecturer = Lecturer::find($lecturerId);
            if (!$lecturer) continue;
            
            $maxPerDay = $this->getMaxClassesPerDayForLecturer($lecturer);
            
            if ($count > $maxPerDay) {
                $this->violations[] = [
                    'type' => 'lecturer_daily_load_exceeded',
                    'severity' => 'critical',
                    'message' => "Dosen {$lecturer->name} mengajar {$count} kelas pada hari {$day}, " .
                                "melebihi batas {$maxPerDay}",
                    'lecturer_id' => $lecturerId,
                    'day' => $day,
                    'current_count' => $count,
                    'max_count' => $maxPerDay,
                ];
            }
        }
    }

    /**
     * Validasi constraint dosen struktural
     */
    private function validateStructuralLecturerConstraints(): void
    {
        foreach ($this->schedules as $schedule) {
            $lecturer = $schedule->lecturer;
            
            if ($lecturer->type !== 'struktural') {
                continue;
            }
            
            $timeslot = $schedule->timeslot;
            
            // Cek hari terlarang: Senin 13:30-16:30, Selasa (full untuk Dekan), Rabu (full)
            $position = $this->getStructuralPosition($lecturer);
            
            // Senin 13:30-16:30 wajib kosong
            if ($timeslot->day === 'Mon') {
                $start = strtotime($timeslot->start_time);
                $blockStart = strtotime('13:30:00');
                $blockEnd = strtotime('16:30:00');
                
                if ($start >= $blockStart && $start < $blockEnd) {
                    $this->violations[] = [
                        'type' => 'structural_blocked_time',
                        'severity' => 'critical',
                        'message' => "Dosen struktural {$lecturer->name} tidak boleh mengajar pada " .
                                    "Senin 13:30-16:30",
                        'schedule_id' => $schedule->id,
                    ];
                }
            }
            
            // Selasa full day untuk Dekan
            if ($position === 'dekan' && $timeslot->day === 'Tue') {
                $this->violations[] = [
                    'type' => 'structural_blocked_day',
                    'severity' => 'critical',
                    'message' => "Dekan {$lecturer->name} tidak boleh mengajar pada hari Selasa",
                    'schedule_id' => $schedule->id,
                ];
            }
            
            // Rabu full day untuk semua struktural
            if ($timeslot->day === 'Wed') {
                $this->violations[] = [
                    'type' => 'structural_blocked_day',
                    'severity' => 'critical',
                    'message' => "Dosen struktural {$lecturer->name} tidak boleh mengajar pada hari Rabu",
                    'schedule_id' => $schedule->id,
                ];
            }
        }
    }

    /**
     * Validasi constraint dosen tetap
     */
    private function validateTetapLecturerConstraints(): void
    {
        foreach ($this->schedules as $schedule) {
            $lecturer = $schedule->lecturer;
            
            if ($lecturer->type !== 'biasa') {
                continue;
            }
            
            $timeslot = $schedule->timeslot;
            
            // Jumat pagi wajib kosong
            if ($timeslot->day === 'Fri') {
                $start = strtotime($timeslot->start_time);
                $blockStart = strtotime('08:00:00');
                $blockEnd = strtotime('12:00:00');
                
                if ($start >= $blockStart && $start < $blockEnd) {
                    $this->violations[] = [
                        'type' => 'tetap_friday_morning',
                        'severity' => 'critical',
                        'message' => "Dosen tetap {$lecturer->name} tidak boleh mengajar pada Jumat pagi",
                        'schedule_id' => $schedule->id,
                    ];
                }
            }
        }
    }

    /**
     * Validasi constraint dosen tidak tetap (LB)
     */
    private function validateLbLecturerConstraints(): void
    {
        foreach ($this->schedules as $schedule) {
            $lecturer = $schedule->lecturer;
            
            if ($lecturer->type !== 'tidak_tetap') {
                continue;
            }
            
            $timeslot = $schedule->timeslot;
            $allowedDays = ['Thu', 'Fri', 'Sat'];
            
            if (!in_array($timeslot->day, $allowedDays)) {
                $this->violations[] = [
                    'type' => 'lb_wrong_day',
                    'severity' => 'critical',
                    'message' => "Dosen LB {$lecturer->name} hanya boleh mengajar pada Kamis, Jumat, atau Sabtu",
                    'schedule_id' => $schedule->id,
                ];
            }
        }
    }

    /**
     * Validasi jumlah kelas per hari per kelas mahasiswa
     */
    private function validateClassDailyLoad(): void
    {
        $classDaily = [];
        
        foreach ($this->schedules as $schedule) {
            if (!$schedule->courseClass || !$schedule->courseClass->studentClass) {
                continue;
            }
            
            $classId = $schedule->courseClass->studentClass->id;
            $key = "{$classId}_{$schedule->timeslot->day}";
            $classDaily[$key] = ($classDaily[$key] ?? 0) + 1;
        }
        
        foreach ($classDaily as $key => $count) {
            if ($count > 3) {
                [$classId, $day] = explode('_', $key, 2);
                $studentClass = \App\Models\Models\StudentClass::find($classId);
                
                if ($studentClass) {
                    $this->violations[] = [
                        'type' => 'class_daily_load_exceeded',
                        'severity' => 'critical',
                        'message' => "Kelas {$studentClass->name} mengambil {$count} mata kuliah pada hari {$day}, " .
                                    "melebihi batas 3",
                        'class_id' => $classId,
                        'day' => $day,
                        'current_count' => $count,
                    ];
                }
            }
        }
    }

    /**
     * Validasi jeda antar gedung
     */
    private function validateBuildingGaps(): void
    {
        $classSchedules = [];
        
        // Kelompokkan jadwal per kelas per hari
        foreach ($this->schedules as $schedule) {
            if (!$schedule->courseClass || !$schedule->courseClass->studentClass) {
                continue;
            }
            
            $classId = $schedule->courseClass->studentClass->id;
            $day = $schedule->timeslot->day;
            
            $classSchedules["{$classId}_{$day}"][] = $schedule;
        }
        
        foreach ($classSchedules as $schedules) {
            // Sort berdasarkan waktu
            usort($schedules, function($a, $b) {
                return strtotime($a->timeslot->start_time) <=> strtotime($b->timeslot->start_time);
            });
            
            for ($i = 0; $i < count($schedules) - 1; $i++) {
                $current = $schedules[$i];
                $next = $schedules[$i + 1];
                
                $currentEnd = strtotime($current->timeslot->end_time);
                $nextStart = strtotime($next->timeslot->start_time);
                $gap = ($nextStart - $currentEnd) / 60; // dalam menit
                
                if ($gap < 0) {
                    continue; // Ada overlap, sudah ditangani di validateClassConflicts
                }
                
                $currentBuilding = $current->room->building->code;
                $nextBuilding = $next->room->building->code;
                
                $sameBuilding = $currentBuilding === $nextBuilding;
                $requiredGap = $sameBuilding ? 15 : 30;
                
                // Tambah waktu tempuh jika beda gedung
                if (!$sameBuilding) {
                    $travel = $this->travelTime[$currentBuilding][$nextBuilding] ?? 15;
                    $requiredGap += $travel;
                }
                
                if ($gap < $requiredGap) {
                    $studentClass = $current->courseClass->studentClass;
                    $this->violations[] = [
                        'type' => 'insufficient_building_gap',
                        'severity' => 'warning',
                        'message' => "Kelas {$studentClass->name} memiliki jeda hanya {$gap} menit antara " .
                                    "{$currentBuilding} dan {$nextBuilding}, minimal {$requiredGap} menit",
                        'schedule_ids' => [$current->id, $next->id],
                    ];
                }
            }
        }
    }

    /**
     * Validasi jam istirahat (11:30-13:00)
     */
    private function validateBreakTime(): void
    {
        foreach ($this->schedules as $schedule) {
            $timeslot = $schedule->timeslot;
            $start = strtotime($timeslot->start_time);
            $end = strtotime($timeslot->end_time);
            $breakStart = strtotime('11:30:00');
            $breakEnd = strtotime('13:00:00');
            
            // Cek apakah jadwal overlap dengan jam istirahat
            if (($start < $breakEnd && $end > $breakStart)) {
                $this->violations[] = [
                    'type' => 'break_time_violation',
                    'severity' => 'critical',
                    'message' => "Jadwal pada {$timeslot->day} {$timeslot->start_time} bentrok dengan jam istirahat 11:30-13:00",
                    'schedule_id' => $schedule->id,
                ];
            }
        }
    }

    /**
     * Validasi tingkat 1 tidak boleh kuliah Sabtu
     */
    private function validateLevel1Saturday(): void
    {
        foreach ($this->schedules as $schedule) {
            if (!$schedule->courseClass || !$schedule->courseClass->studentClass) {
                continue;
            }
            
            $level = $schedule->courseClass->studentClass->level;
            $timeslot = $schedule->timeslot;
            
            if ($level == 1 && $timeslot->day === 'Sat') {
                $studentClass = $schedule->courseClass->studentClass;
                $this->violations[] = [
                    'type' => 'level1_saturday',
                    'severity' => 'warning',
                    'message' => "Kelas tingkat 1 ({$studentClass->name}) sebaiknya tidak memiliki kuliah hari Sabtu",
                    'schedule_id' => $schedule->id,
                ];
            }
        }
    }

    /**
     * Validasi prioritas gedung berdasarkan tingkat
     */
    private function validateRoomLevelPreference(): void
    {
        foreach ($this->schedules as $schedule) {
            if (!$schedule->courseClass || !$schedule->courseClass->studentClass) {
                continue;
            }
            
            $level = $schedule->courseClass->studentClass->level;
            $buildingCode = $schedule->room->building->code;
            $roomCode = $schedule->room->code;
            $floor = $this->getRoomFloor($roomCode);
            
            // Gedung Cacuk (B) hanya untuk tingkat 4
            if ($buildingCode === 'B' && $level < 4) {
                $this->violations[] = [
                    'type' => 'wrong_building_level',
                    'severity' => 'warning',
                    'message' => "Gedung Cacuk (B) sebaiknya hanya untuk tingkat 4",
                    'schedule_id' => $schedule->id,
                ];
            }
            
            // GKU lt 8 & 9 hanya untuk kelas internasional
            if ($buildingCode === 'GKU' && in_array($floor, [8, 9])) {
                $studentClass = $schedule->courseClass->studentClass;
                if (!$this->isInternationalClass($studentClass->name)) {
                    $this->violations[] = [
                        'type' => 'wrong_building_international',
                        'severity' => 'warning',
                        'message' => "GKU lantai 8-9 sebaiknya hanya untuk kelas internasional",
                        'schedule_id' => $schedule->id,
                    ];
                }
            }
            
            // GKU prioritas tingkat 1, tapi tingkat lain juga boleh
            // TULT untuk tingkat 2 & 3
        }
    }

    /**
     * Helper methods
     */
    private function getMaxSksForLecturer(Lecturer $lecturer): int
    {
        $position = $this->getStructuralPosition($lecturer);
        
        if ($lecturer->type === 'struktural') {
            if (in_array($position, ['dekan', 'wadek'])) {
                return 6;
            }
            return 9; // Kaprodi, Sekprodi, KaUR
        }
        
        if ($lecturer->type === 'tidak_tetap') {
            return 18;
        }
        
        return $lecturer->max_sks ?: 12; // Tetap
    }

    private function getMaxCoursesForLecturer(Lecturer $lecturer): int
    {
        return 3; // Semua dosen maksimal 3 mata kuliah berbeda
    }

    private function getMaxClassesPerDayForLecturer(Lecturer $lecturer): int
    {
        return 3; // Semua dosen maksimal 3 kelas per hari
    }

    private function getStructuralPosition(Lecturer $lecturer): ?string
    {
        // Deteksi posisi dari nama (bisa ditingkatkan dengan field tersendiri)
        $name = strtolower($lecturer->name);
        
        if (str_contains($name, 'dekan')) {
            return 'dekan';
        }
        if (str_contains($name, 'wadek') || str_contains($name, 'wakil dekan')) {
            return 'wadek';
        }
        if (str_contains($name, 'kaprodi') || str_contains($name, 'kepala prodi')) {
            return 'kaprodi';
        }
        if (str_contains($name, 'sekprodi') || str_contains($name, 'sekretaris prodi')) {
            return 'sekprodi';
        }
        if (str_contains($name, 'kaur') || str_contains($name, 'kepala urusan')) {
            return 'kaur';
        }
        
        return null;
    }

    private function getRoomFloor(string $code): int
    {
        $parts = explode('-', $code);
        $numbers = end($parts);
        return (int) substr($numbers, 0, 1);
    }

    private function isInternationalClass(string $name): bool
    {
        return str_contains(strtolower($name), 'int') || 
               str_contains(strtolower($name), 'international');
    }
}

