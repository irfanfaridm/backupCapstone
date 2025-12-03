<?php

namespace App\Services\Scheduler;

use App\Models\Models\Lecturer;
use App\Models\Models\Room;
use App\Models\Models\Timeslot;
use App\Models\Models\CourseClass;
use App\Models\Models\Schedule;
use App\Models\Models\TeachingAssignment;
use Illuminate\Support\Facades\Log;

/**
 * ConstraintScheduler - Generator jadwal berbasis Constraint Programming
 * 
 * Menggunakan pendekatan backtracking dengan constraint propagation
 * untuk menghasilkan jadwal yang memenuhi semua aturan.
 */
class ConstraintScheduler
{
    // Waktu tempuh antar gedung (dalam menit)
    private $travelTime = [
        'GKU' => ['TULT' => 10, 'B' => 15, 'GB' => 15],
        'TULT' => ['GKU' => 10, 'B' => 12, 'GB' => 12],
        'B' => ['GKU' => 15, 'TULT' => 12, 'GB' => 5],
        'GB' => ['GKU' => 15, 'TULT' => 12, 'B' => 5],
    ];

    private $rooms;
    private $timeslots;
    private $assignments = [];
    private $solutions = [];
    private $currentSolution = [];
    private $bestSolution = null;
    private $bestScore = PHP_INT_MAX;
    private $maxBacktracks = 5000;
    private $backtrackCount = 0;

    // State tracking untuk constraint checking
    private $roomBusy = [];
    private $lecturerBusy = [];
    private $classBusy = [];
    private $lecturerDailyClasses = [];
    private $classDailyClasses = [];
    private $lecturerSks = [];
    private $lecturerCourseSet = [];
    private $lecturerSchedule = [];
    private $classSchedule = [];
    private $diagnosticInfo = [];

    public function generate($semesterType = null): array
    {
        $startTime = microtime(true);
        
        // Load data
        $this->loadData($semesterType);
        
        if (empty($this->assignments)) {
            return [
                'ok' => false,
                'message' => 'Tidak ada assignment untuk dijadwalkan',
            ];
        }

        // Sort assignments berdasarkan constraint complexity (most constrained first)
        $this->assignments = $this->sortAssignmentsByConstraint($this->assignments);

        // Reset state
        $this->resetState();

        // Generate dengan backtracking
        $this->backtrackGenerate(0);

        // Gunakan best solution yang ditemukan (jika ada)
        $solution = $this->bestSolution;
        
        if (empty($solution)) {
            // Jika backtracking gagal, gunakan greedy dengan repair
            $solution = $this->greedyGenerateWithRepair();
        }

        if (empty($solution)) {
            $executionTime = microtime(true) - $startTime;
            return [
                'ok' => false,
                'message' => 'Gagal membuat jadwal. Tidak ada solusi yang valid ditemukan.',
                'total_assignments' => count($this->assignments),
                'placed' => 0,
                'failed' => count($this->assignments),
                'execution_time' => round($executionTime, 2),
            ];
        }

        // Simpan hasil
        Schedule::query()->delete();
        foreach ($solution as $placement) {
            Schedule::create([
                'teaching_assignment_id' => $placement['teaching_assignment_id'] ?? null,
                'lecturer_id' => $placement['lecturer_id'],
                'course_class_id' => $placement['course_class_id'],
                'room_id' => $placement['room_id'],
                'timeslot_id' => $placement['timeslot_id'],
            ]);
        }

        $executionTime = microtime(true) - $startTime;

        $result = [
            'ok' => true,
            'placements' => $solution,
            'total_assignments' => count($this->assignments),
            'placed' => count($solution),
            'failed' => count($this->assignments) - count($solution),
            'backtrack_count' => $this->backtrackCount,
            'execution_time' => round($executionTime, 2),
        ];
        
        // Tambahkan diagnostic info jika ada
        if (!empty($this->diagnosticInfo)) {
            $result['diagnostic'] = $this->diagnosticInfo;
            
            // Analisis: berapa banyak kelas yang seharusnya dapat jadwal
            if (isset($this->diagnosticInfo['assignments_detail'])) {
                $classesByLevel = [];
                foreach ($this->diagnosticInfo['assignments_detail'] as $detail) {
                    $level = $detail['level'] ?? '?';
                    if (!isset($classesByLevel[$level])) {
                        $classesByLevel[$level] = [];
                    }
                    $classesByLevel[$level][$detail['class']] = true;
                }
                
                $result['classes_analysis'] = [];
                foreach ($classesByLevel as $level => $classes) {
                    $result['classes_analysis']["Tingkat {$level}"] = [
                        'total_classes' => count($classes),
                        'classes' => array_keys($classes),
                    ];
                }
            }
            
            // Warning jika jumlah assignment sedikit atau banyak yang gagal
            if (count($this->assignments) < 5) {
                $result['warning'] = '⚠️ Hanya ' . count($this->assignments) . ' assignment yang dibuat. Pastikan Anda sudah membuat CourseClass untuk setiap kombinasi Mata Kuliah + Kelas.';
            } elseif (count($solution) < count($this->assignments) * 0.7) {
                // Jika kurang dari 70% berhasil ditempatkan
                $result['warning'] = "⚠️ Hanya " . count($solution) . " dari " . count($this->assignments) . " assignment yang berhasil ditempatkan. " . 
                                   "Mungkin constraint terlalu ketat atau tidak ada cukup ruangan/timeslot. " .
                                   "Cek jumlah ruangan dan timeslot yang tersedia.";
            }
        }
        
        return $result;
    }

    /**
     * Load semua data yang diperlukan
     */
    private function loadData($semesterType): void
    {
        $this->rooms = Room::with('building')->get();
        $this->timeslots = Timeslot::orderBy('day')->orderBy('start_time')->get();

        // Load TeachingAssignments (prioritas utama)
        $teachingAssignmentsQuery = TeachingAssignment::with([
            'lecturer',
            'courseClass.course',
            'courseClass.studentClass'
        ]);
        
        if ($semesterType) {
            $targets = $semesterType === 'ganjil' ? [1, 3, 5, 7] : [2, 4, 6, 8];
            $teachingAssignmentsQuery->whereHas('courseClass.course', function ($q) use ($targets) {
                $q->whereIn('semester', $targets);
            });
        }
        
        $teachingAssignments = $teachingAssignmentsQuery->get();
        
        // Gunakan TeachingAssignment jika ada
        if ($teachingAssignments->count() > 0) {
            foreach ($teachingAssignments as $ta) {
                $this->assignments[] = (object)[
                    'teaching_assignment_id' => $ta->id,
                    'lecturer' => $ta->lecturer,
                    'lecturer_id' => $ta->lecturer_id,
                    'courseClass' => $ta->courseClass,
                    'course_class_id' => $ta->course_class_id,
                    'course' => $ta->courseClass->course,
                ];
            }
        } else {
            // Fallback: gunakan cara lama (Lecturer → Courses → CourseClasses)
            // Ini untuk backward compatibility jika belum ada TeachingAssignment
            $lecturers = Lecturer::with('courses')->get();
            
            $courseClassesQuery = CourseClass::with(['course', 'studentClass']);
            
            if ($semesterType) {
                $targets = $semesterType === 'ganjil' ? [1, 3, 5, 7] : [2, 4, 6, 8];
                $courseClassesQuery->whereHas('course', function ($q) use ($targets) {
                    $q->whereIn('semester', $targets);
                });
            }
            
            $courseClasses = $courseClassesQuery->get();
            
            foreach ($lecturers as $lecturer) {
                foreach ($lecturer->courses as $course) {
                    $matchingClasses = $courseClasses->where('course_id', $course->id);
                    foreach ($matchingClasses as $courseClass) {
                        $this->assignments[] = (object)[
                            'teaching_assignment_id' => null,
                            'lecturer' => $lecturer,
                            'lecturer_id' => $lecturer->id,
                            'courseClass' => $courseClass,
                            'course_class_id' => $courseClass->id,
                            'course' => $course,
                        ];
                    }
                }
            }
        }
        
        // Simpan informasi diagnostic
        $courseClasses = collect();
        foreach ($this->assignments as $assignment) {
            if ($assignment->courseClass) {
                $courseClasses->push($assignment->courseClass);
            }
        }
        $courseClasses = $courseClasses->unique('id');
        
        $this->diagnosticInfo = [
            'total_assignments' => count($this->assignments),
            'using_teaching_assignments' => collect($this->assignments)->first(function($a) {
                return isset($a->teaching_assignment_id) && $a->teaching_assignment_id !== null;
            }) !== null,
            'total_course_classes' => $courseClasses->count(),
            'assignments_detail' => collect($this->assignments)->map(function($a) {
                return [
                    'lecturer' => $a->lecturer->name ?? 'Unknown',
                    'course' => $a->course->name ?? 'Unknown',
                    'class' => $a->courseClass->studentClass->name ?? $a->courseClass->class_code ?? 'Unknown',
                    'level' => $a->courseClass->studentClass->level ?? '?',
                ];
            })->toArray(),
        ];
    }

    /**
     * Reset state untuk backtracking
     */
    private function resetState(): void
    {
        $this->roomBusy = [];
        $this->lecturerBusy = [];
        $this->classBusy = [];
        $this->lecturerDailyClasses = [];
        $this->classDailyClasses = [];
        $this->lecturerSks = [];
        $this->lecturerCourseSet = [];
        $this->lecturerSchedule = [];
        $this->classSchedule = [];
        $this->currentSolution = [];
        $this->bestSolution = null;
        $this->bestScore = PHP_INT_MAX;
        $this->backtrackCount = 0;
    }

    /**
     * Sort assignments berdasarkan constraint complexity (most constrained first)
     */
    private function sortAssignmentsByConstraint(array $assignments): array
    {
        usort($assignments, function($a, $b) {
            $scoreA = $this->getConstraintScore($a);
            $scoreB = $this->getConstraintScore($b);
            return $scoreB <=> $scoreA; // Higher score = more constrained = place first
        });
        
        return $assignments;
    }

    /**
     * Hitung constraint score untuk assignment (semakin tinggi semakin sulit ditempatkan)
     */
    private function getConstraintScore($assignment): int
    {
        $score = 0;
        $lecturer = $assignment->lecturer;
        
        // Dosen struktural lebih sulit (lebih banyak constraint)
        if ($lecturer->type === 'struktural') {
            $score += 50;
            $position = $this->getStructuralPosition($lecturer);
            if (in_array($position, ['dekan', 'wadek'])) {
                $score += 30; // Lebih sulit lagi
            }
        }
        
        // Dosen LB hanya boleh hari tertentu
        if ($lecturer->type === 'tidak_tetap') {
            $score += 20;
        }
        
        // Tingkat 1 tidak boleh Sabtu
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            if ($assignment->courseClass->studentClass->level == 1) {
                $score += 10;
            }
        }
        
        return $score;
    }

    /**
     * Backtracking algorithm dengan constraint propagation
     * Mencari solusi terbaik dengan mencari semua kemungkinan
     */
    private function backtrackGenerate(int $index): void
    {
        // Base case: semua assignment sudah ditempatkan
        if ($index >= count($this->assignments)) {
            $score = $this->calculateSolutionScore($this->currentSolution);
            $placementCount = count($this->currentSolution);
            $requiredCount = (int)(count($this->assignments) * 0.9); // Minimal 90%
            
            if ($score < $this->bestScore && $placementCount >= $requiredCount) {
                // Hanya simpan jika setidaknya 90% assignment berhasil ditempatkan
                $this->bestScore = $score;
                $this->bestSolution = []; // Reset
                foreach ($this->currentSolution as $sol) {
                $this->bestSolution[] = [
                    'teaching_assignment_id' => $sol['teaching_assignment_id'] ?? null,
                    'lecturer_id' => $sol['lecturer_id'],
                    'course_class_id' => $sol['course_class_id'],
                    'room_id' => $sol['room_id'],
                    'timeslot_id' => $sol['timeslot_id'],
                ];
                }
            }
            return;
        }

        if ($this->backtrackCount > $this->maxBacktracks) {
            return; // Limit backtracking untuk menghindari infinite loop
        }

        $assignment = $this->assignments[$index];
        
        // Dapatkan candidate placements yang valid
        $candidates = $this->getValidCandidates($assignment, $index);
        
        if (empty($candidates)) {
            // Skip assignment ini dan lanjutkan (partial solution)
            $this->backtrackGenerate($index + 1);
            return;
        }

        // Sort candidates berdasarkan score (best first)
        usort($candidates, function($a, $b) {
            return $a['score'] <=> $b['score'];
        });

        // Coba setiap candidate (batasi untuk efisiensi)
        $tried = 0;
        $maxCandidates = min(20, count($candidates)); // Coba maksimal 20 candidate terbaik
        
        foreach ($candidates as $candidate) {
            if ($tried >= $maxCandidates) break;
            
            // Apply placement
            $this->applyPlacement($assignment, $candidate);
            $this->currentSolution[] = $candidate;
            
            // Rekursif ke assignment berikutnya
            $this->backtrackGenerate($index + 1);
            
            // Backtrack: remove placement
            $this->removePlacement($assignment, $candidate);
            array_pop($this->currentSolution);
            $this->backtrackCount++;
            $tried++;
            
            // Jika sudah dapat solusi yang bagus (100% placement), bisa stop early
            if (!empty($this->bestSolution) && count($this->bestSolution) === count($this->assignments)) {
                break;
            }
        }
        
        // Juga coba skip assignment ini (untuk partial solution)
        if (empty($this->bestSolution) || count($this->bestSolution) < count($this->assignments)) {
            $this->backtrackGenerate($index + 1);
        }
    }

    /**
     * Dapatkan semua candidate placements yang valid untuk assignment
     */
    private function getValidCandidates($assignment, int $index): array
    {
        $candidates = [];
        
        $sortedTimeslots = $this->sortTimeslotsByPriority($this->timeslots, $assignment);
        $sortedRooms = $this->sortRoomsByPriority($this->rooms, $assignment);
        
        foreach ($sortedTimeslots as $timeslot) {
            foreach ($sortedRooms as $room) {
                if ($this->canPlace($assignment, $room, $timeslot)) {
                    $score = $this->calculatePlacementScore($assignment, $room, $timeslot);
                    $candidates[] = [
                        'teaching_assignment_id' => $assignment->teaching_assignment_id ?? null,
                        'lecturer_id' => $assignment->lecturer_id,
                        'course_class_id' => $assignment->course_class_id,
                        'room_id' => $room->id,
                        'timeslot_id' => $timeslot->id,
                        'room' => $room,
                        'timeslot' => $timeslot,
                        'score' => $score,
                    ];
                }
            }
        }
        
        return $candidates;
    }

    /**
     * Cek apakah placement valid (semua constraint terpenuhi)
     */
    private function canPlace($assignment, Room $room, Timeslot $timeslot): bool
    {
        $lecturer = $assignment->lecturer;
        $lecturerId = $lecturer->id;

        // 1. Ruangan tidak boleh double booking
        if (!empty($this->roomBusy[$room->id][$timeslot->id])) {
            return false;
        }

        // 2. Dosen tidak boleh double booking
        if (!empty($this->lecturerBusy[$lecturerId][$timeslot->id])) {
            return false;
        }

        // 3. Kelas tidak boleh double booking
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $classId = $assignment->courseClass->studentClass->id;
            if (!empty($this->classBusy[$classId][$timeslot->id])) {
                return false;
            }
        }

        // 4. Dosen daily load
        $day = $timeslot->day;
        $dailyCount = $this->lecturerDailyClasses[$lecturerId][$day] ?? 0;
        if ($dailyCount >= $this->getMaxClassesPerDay($lecturer)) {
            return false;
        }

        // 5. Kelas daily load
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $classId = $assignment->courseClass->studentClass->id;
            $classDailyCount = $this->classDailyClasses[$classId][$day] ?? 0;
            if ($classDailyCount >= 3) {
                return false;
            }
        }

        // 6. Dosen SKS limit
        $course = $assignment->course;
        $currentSks = $this->lecturerSks[$lecturerId] ?? 0;
        $courseSks = $course->sks ?? 0;
        $maxSks = $this->getMaxSks($lecturer);
        if ($currentSks + $courseSks > $maxSks) {
            return false;
        }

        // 7. Dosen max courses
        $courseId = $course->id ?? null;
        if ($courseId) {
            $courseSet = $this->lecturerCourseSet[$lecturerId] ?? [];
            if (empty($courseSet[$courseId]) && count($courseSet) >= 3) {
                return false;
            }
        }

        // 8. Dosen LB hanya hari tertentu
        if ($lecturer->type === 'tidak_tetap' && !in_array($timeslot->day, ['Thu', 'Fri', 'Sat'])) {
            return false;
        }

        // 9. Dosen tetap tidak boleh Jumat pagi
        if ($lecturer->type === 'biasa' && $this->isFridayMorning($timeslot)) {
            return false;
        }

        // 10. Dosen struktural - blocked times
        if ($lecturer->type === 'struktural' && $this->isStructuralBlockedTime($lecturer, $timeslot)) {
            return false;
        }

        // 11. Jam istirahat
        if ($this->isBreakTime($timeslot)) {
            return false;
        }

        // 12. Tingkat 1 tidak boleh Sabtu
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            if ($assignment->courseClass->studentClass->level == 1 && $timeslot->day === 'Sat') {
                return false;
            }
        }

        // 13. Gedung gap requirements
        if (!$this->hasRequiredGap($this->lecturerSchedule[$lecturerId][$day] ?? [], $timeslot, $room)) {
            return false;
        }

        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $classId = $assignment->courseClass->studentClass->id;
            if (!$this->hasRequiredGap($this->classSchedule[$classId][$day] ?? [], $timeslot, $room)) {
                return false;
            }
        }

        // 14. Room level preference (soft constraint, bisa diabaikan jika perlu)
        // Disabled untuk memungkinkan lebih banyak solusi

        return true;
    }

    /**
     * Apply placement ke state
     */
    private function applyPlacement($assignment, array $placement): void
    {
        $lecturerId = $assignment->lecturer_id;
        $room = $placement['room'];
        $timeslot = $placement['timeslot'];
        $day = $timeslot->day;
        
        $this->roomBusy[$room->id][$timeslot->id] = true;
        $this->lecturerBusy[$lecturerId][$timeslot->id] = true;
        
        $this->lecturerDailyClasses[$lecturerId][$day] = 
            ($this->lecturerDailyClasses[$lecturerId][$day] ?? 0) + 1;
        
        $this->lecturerSchedule[$lecturerId][$day][] = [
            'timeslot' => $timeslot,
            'room' => $room,
        ];
        
        $course = $assignment->course;
        $courseId = $course->id ?? null;
        $courseSks = $course->sks ?? 0;
        
        if ($courseId) {
            $this->lecturerCourseSet[$lecturerId][$courseId] = true;
        }
        
        $this->lecturerSks[$lecturerId] = ($this->lecturerSks[$lecturerId] ?? 0) + $courseSks;
        
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $classId = $assignment->courseClass->studentClass->id;
            
            $this->classBusy[$classId][$timeslot->id] = true;
            $this->classDailyClasses[$classId][$day] = 
                ($this->classDailyClasses[$classId][$day] ?? 0) + 1;
            
            $this->classSchedule[$classId][$day][] = [
                'timeslot' => $timeslot,
                'room' => $room,
            ];
        }
    }

    /**
     * Remove placement dari state (untuk backtracking)
     */
    private function removePlacement($assignment, array $placement): void
    {
        $lecturerId = $assignment->lecturer_id;
        $room = $placement['room'];
        $timeslot = $placement['timeslot'];
        $day = $timeslot->day;
        
        unset($this->roomBusy[$room->id][$timeslot->id]);
        unset($this->lecturerBusy[$lecturerId][$timeslot->id]);
        
        $this->lecturerDailyClasses[$lecturerId][$day] = 
            max(0, ($this->lecturerDailyClasses[$lecturerId][$day] ?? 1) - 1);
        
        // Remove from schedule array
        if (isset($this->lecturerSchedule[$lecturerId][$day])) {
            foreach ($this->lecturerSchedule[$lecturerId][$day] as $i => $entry) {
                if ($entry['timeslot']->id === $timeslot->id && $entry['room']->id === $room->id) {
                    unset($this->lecturerSchedule[$lecturerId][$day][$i]);
                    $this->lecturerSchedule[$lecturerId][$day] = array_values($this->lecturerSchedule[$lecturerId][$day]);
                    break;
                }
            }
        }
        
        $course = $assignment->course;
        $courseId = $course->id ?? null;
        $courseSks = $course->sks ?? 0;
        
        // Note: kita tidak remove course dari set karena mungkin masih digunakan di assignment lain
        // Tapi kita kurangi SKS
        $this->lecturerSks[$lecturerId] = max(0, ($this->lecturerSks[$lecturerId] ?? $courseSks) - $courseSks);
        
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $classId = $assignment->courseClass->studentClass->id;
            
            unset($this->classBusy[$classId][$timeslot->id]);
            $this->classDailyClasses[$classId][$day] = 
                max(0, ($this->classDailyClasses[$classId][$day] ?? 1) - 1);
            
            if (isset($this->classSchedule[$classId][$day])) {
                foreach ($this->classSchedule[$classId][$day] as $i => $entry) {
                    if ($entry['timeslot']->id === $timeslot->id && $entry['room']->id === $room->id) {
                        unset($this->classSchedule[$classId][$day][$i]);
                        $this->classSchedule[$classId][$day] = array_values($this->classSchedule[$classId][$day]);
                        break;
                    }
                }
            }
        }
    }

    /**
     * Calculate placement score (lower is better)
     */
    private function calculatePlacementScore($assignment, Room $room, Timeslot $timeslot): int
    {
        $score = 0;
        
        // Prefer gedung sesuai prioritas tingkat
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $level = $assignment->courseClass->studentClass->level;
            $buildingCode = $room->building->code;
            
            if ($buildingCode === 'GKU' && $level === 1) {
                $score -= 10; // Good match
            } elseif ($buildingCode === 'TULT' && in_array($level, [2, 3])) {
                $score -= 5;
            } elseif ($buildingCode === 'B' && $level === 4) {
                $score -= 5;
            } else {
                $score += 5; // Less preferred
            }
        }
        
        // Prefer waktu pagi/siang untuk tingkat rendah
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $level = $assignment->courseClass->studentClass->level;
            $hour = (int)date('H', strtotime($timeslot->start_time));
            
            if ($level <= 2 && $hour < 14) {
                $score -= 3; // Good
            } elseif ($level >= 3 && $hour >= 14) {
                $score -= 3; // Good
            }
        }
        
        // Minimize building changes
        if ($assignment->courseClass && $assignment->courseClass->studentClass) {
            $classId = $assignment->courseClass->studentClass->id;
            $day = $timeslot->day;
            
            $existing = $this->classSchedule[$classId][$day] ?? [];
            if (!empty($existing)) {
                $lastRoom = end($existing)['room'];
                if ($lastRoom->building_id === $room->building_id) {
                    $score -= 2; // Same building = good
                } else {
                    $score += 3; // Different building = penalty
                }
            }
        }
        
        return $score;
    }

    /**
     * Calculate overall solution score
     */
    private function calculateSolutionScore(array $solution): int
    {
        $score = 0;
        
        // Count building changes per class per day
        $classDailyBuildings = [];
        
        foreach ($solution as $placement) {
            // Find assignment
            $assignment = null;
            foreach ($this->assignments as $a) {
                if ($a->lecturer_id == $placement['lecturer_id'] && 
                    $a->course_class_id == $placement['course_class_id']) {
                    $assignment = $a;
                    break;
                }
            }
            
            if (!$assignment || !$assignment->courseClass || !$assignment->courseClass->studentClass) {
                continue;
            }
            
            $classId = $assignment->courseClass->studentClass->id;
            $room = $this->rooms->firstWhere('id', $placement['room_id']);
            $timeslot = $this->timeslots->firstWhere('id', $placement['timeslot_id']);
            
            if (!$room || !$timeslot) continue;
            
            $key = "{$classId}_{$timeslot->day}";
            
            if (!isset($classDailyBuildings[$key])) {
                $classDailyBuildings[$key] = [];
            }
            
            $classDailyBuildings[$key][] = $room->building_id;
        }
        
        // Penalize building changes
        foreach ($classDailyBuildings as $buildings) {
            $prev = null;
            foreach ($buildings as $building) {
                if ($prev !== null && $prev !== $building) {
                    $score += 5; // Penalty for building change
                }
                $prev = $building;
            }
        }
        
        return $score;
    }

    /**
     * Greedy generate dengan repair mechanism (fallback)
     */
    private function greedyGenerateWithRepair(): array
    {
        $this->resetState();
        $result = [];
        $failed = [];

        foreach ($this->assignments as $assignment) {
            $placed = false;
            $candidates = $this->getValidCandidates($assignment, 0);
            
            if (!empty($candidates)) {
                // Pilih candidate terbaik
                usort($candidates, function($a, $b) {
                    return $a['score'] <=> $b['score'];
                });
                
                $best = $candidates[0];
                $this->applyPlacement($assignment, $best);
                $result[] = $best;
                $placed = true;
            }

            if (!$placed) {
                $failed[] = [
                    'lecturer' => $assignment->lecturer->name,
                    'course' => $assignment->course->name ?? 'Unknown',
                    'course_class' => $assignment->courseClass->class_code ?? 'Unknown',
                ];
            }
        }

        return $result;
    }

    // Helper methods untuk constraint checking

    private function hasRequiredGap(array $existing, Timeslot $candidate, Room $room): bool
    {
        if (empty($existing)) {
            return true;
        }

        $candidateStart = strtotime($candidate->start_time);
        foreach ($existing as $entry) {
            $other = $entry['timeslot'];
            if ($other->day !== $candidate->day) {
                continue;
            }
            
            $gap = ($candidateStart - strtotime($other->end_time)) / 60;
            if ($gap < 0) {
                continue;
            }

            $otherRoom = $entry['room'];
            $sameBuilding = $room->building_id === $otherRoom->building_id;
            
            if ($sameBuilding) {
                $required = 15;
            } else {
                $travelTime = $this->getTravelTime($otherRoom->building->code, $room->building->code);
                $required = 30 + $travelTime;
            }

            if ($gap < $required) {
                return false;
            }
        }

        return true;
    }

    private function getTravelTime(string $fromBuilding, string $toBuilding): int
    {
        if ($fromBuilding === $toBuilding) {
            return 0;
        }
        
        return $this->travelTime[$fromBuilding][$toBuilding] ?? 15;
    }

    private function isBreakTime($timeslot): bool
    {
        $start = strtotime($timeslot->start_time);
        $end = strtotime($timeslot->end_time);
        $breakStart = strtotime('11:30:00');
        $breakEnd = strtotime('13:00:00');
        
        return ($start < $breakEnd && $end > $breakStart);
    }

    private function isFridayMorning($timeslot): bool
    {
        if ($timeslot->day !== 'Fri') {
            return false;
        }

        $start = strtotime($timeslot->start_time);
        $breakStart = strtotime('08:00:00');
        $breakEnd = strtotime('12:00:00');
        
        return ($start >= $breakStart && $start < $breakEnd);
    }

    private function isStructuralBlockedTime(Lecturer $lecturer, Timeslot $timeslot): bool
    {
        if ($lecturer->type !== 'struktural') {
            return false;
        }

        $position = $this->getStructuralPosition($lecturer);
        $day = $timeslot->day;
        
        // Senin 13:30-16:30 wajib kosong
        if ($day === 'Mon') {
            $start = strtotime($timeslot->start_time);
            $blockStart = strtotime('13:30:00');
            $blockEnd = strtotime('16:30:00');
            
            if ($start >= $blockStart && $start < $blockEnd) {
                return true;
            }
        }
        
        // Selasa full day untuk Dekan
        if ($position === 'dekan' && $day === 'Tue') {
            return true;
        }
        
        // Rabu full day untuk semua struktural
        if ($day === 'Wed') {
            return true;
        }

        return false;
    }

    private function getStructuralPosition(Lecturer $lecturer): ?string
    {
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

    private function getMaxSks(Lecturer $lecturer): int
    {
        if ($lecturer->type === 'struktural') {
            $position = $this->getStructuralPosition($lecturer);
            if (in_array($position, ['dekan', 'wadek'])) {
                return 6;
            }
            return 9;
        }
        
        if ($lecturer->type === 'tidak_tetap') {
            return 18;
        }
        
        return $lecturer->max_sks ?: 12;
    }

    private function getMaxClassesPerDay(Lecturer $lecturer): int
    {
        return 3;
    }

    private function sortTimeslotsByPriority($timeslots, $assignment)
    {
        $lecturer = $assignment->lecturer;
        
        return $timeslots->sortBy(function ($timeslot) use ($lecturer) {
            $priority = 0;

            if ($lecturer->type === 'tidak_tetap') {
                $preferred = ['Thu', 'Fri', 'Sat'];
                if (in_array($timeslot->day, $preferred)) {
                    $priority -= 10;
                } else {
                    $priority += 100; // Never use
                }
            }

            if ($lecturer->type === 'biasa' && $this->isFridayMorning($timeslot)) {
                $priority += 100;
            }

            if ($this->isBreakTime($timeslot)) {
                $priority += 100;
            }

            return $priority;
        });
    }

    private function sortRoomsByPriority($rooms, $assignment)
    {
        $courseClass = $assignment->courseClass;
        
        return $rooms->sortBy(function ($room) use ($courseClass) {
            $priority = 0;

            if ($courseClass && $courseClass->studentClass) {
                $level = (int) $courseClass->studentClass->level;
                $code = $room->building->code;

                if ($code === 'GKU' && $level === 1) {
                    $priority -= 15;
                }
                if ($code === 'TULT' && in_array($level, [2, 3])) {
                    $priority -= 10;
                }
                if ($code === 'B' && $level === 4) {
                    $priority -= 10;
                }
            }

            return $priority;
        });
    }
}
