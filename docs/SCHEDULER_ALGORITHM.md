# Dokumentasi Algoritma Generator Jadwal - Constraint Programming

## Ringkasan

Sistem generator jadwal menggunakan pendekatan **Constraint Programming (CP)** dengan algoritma **Backtracking** dan **Constraint Propagation** untuk menghasilkan jadwal perkuliahan yang memenuhi semua aturan fakultas.

## Arsitektur Sistem

### Komponen Utama

1. **ConstraintScheduler** (`app/Services/Scheduler/ConstraintScheduler.php`)
   - Engine utama untuk generate jadwal
   - Menggunakan backtracking algorithm
   - Menangani semua constraint checking

2. **ConstraintValidator** (`app/Services/Scheduler/ConstraintValidator.php`)
   - Validator komprehensif untuk memverifikasi jadwal
   - Mengecek semua pelanggaran constraint
   - Mengembalikan laporan detail violations

## Alur Kerja Algoritma

### 1. Load Data

```php
loadData($semesterType)
```

- Memuat semua **Lecturer** beserta mata kuliah yang diampu
- Memuat **CourseClass** sesuai semester (ganjil/genap)
- Memuat **Room** dan **Timeslot** yang tersedia
- Membuat **assignments** dari kombinasi dosen → course → course_class

### 2. Sort Assignments (Most Constrained First)

```php
sortAssignmentsByConstraint($assignments)
```

Assignments diurutkan berdasarkan kompleksitas constraint:
- Dosen struktural (terutama Dekan/Wadek): score +50, +30
- Dosen LB (hanya hari tertentu): score +20
- Tingkat 1 (tidak boleh Sabtu): score +10

**Prinsip**: Assignment yang paling banyak constraint-nya ditempatkan lebih dulu untuk menghindari dead-end di akhir.

### 3. Backtracking Algorithm

```php
backtrackGenerate($index)
```

Algoritma rekursif yang menggunakan pendekatan **Depth-First Search**:

1. **Base Case**: Jika semua assignment sudah ditempatkan
   - Hitung score solusi
   - Simpan jika lebih baik dari solusi sebelumnya
   - Minimal 90% assignment harus berhasil ditempatkan

2. **Constraint Checking**: Untuk setiap assignment
   - Dapatkan semua candidate placements yang valid
   - Sort berdasarkan score (terbaik pertama)
   - Coba maksimal 20 candidate terbaik

3. **Recursive Call**: 
   - Apply placement ke state
   - Rekursif ke assignment berikutnya
   - Backtrack jika tidak berhasil
   - Remove placement dari state

4. **Early Stopping**: 
   - Limit backtracking (maksimal 5000)
   - Stop jika sudah dapat solusi 100%

### 4. Constraint Checking

Fungsi `canPlace()` mengecek 14 constraint:

#### Hard Constraints (Must Pass)

1. **Ruangan tidak boleh double booking**
2. **Dosen tidak boleh double booking**
3. **Kelas tidak boleh double booking**
4. **Dosen daily load** (maksimal 3 kelas/hari)
5. **Kelas daily load** (maksimal 3 mata kuliah/hari)
6. **Dosen SKS limit** (tergantung tipe dan posisi)
7. **Dosen max courses** (maksimal 3 mata kuliah berbeda)
8. **Dosen LB hanya hari tertentu** (Kamis, Jumat, Sabtu)
9. **Dosen tetap tidak boleh Jumat pagi** (08:00-12:00)
10. **Dosen struktural blocked times**:
    - Senin 13:30-16:30 (semua struktural)
    - Selasa full day (Dekan)
    - Rabu full day (semua struktural)
11. **Jam istirahat** (11:30-13:00 tidak boleh digunakan)
12. **Tingkat 1 tidak boleh Sabtu**
13. **Gedung gap requirements**:
    - Gedung sama: minimal 15 menit
    - Gedung berbeda: minimal 30 menit + waktu tempuh
14. **Room level preference** (soft constraint, bisa diabaikan)

### 5. Placement Score

Fungsi `calculatePlacementScore()` menghitung score untuk optimasi:

- **Building preference**: Gedung sesuai prioritas tingkat (-10 sampai +5)
- **Time preference**: Pagi untuk tingkat rendah (-3)
- **Building changes**: Minimize perubahan gedung (-2 sama gedung, +3 beda gedung)

**Lower score = better placement**

### 6. Fallback: Greedy with Repair

Jika backtracking gagal, sistem menggunakan **Greedy Algorithm**:

```php
greedyGenerateWithRepair()
```

- Place assignments secara berurutan
- Pilih candidate terbaik yang valid
- Tidak ada backtracking (lebih cepat, mungkin kurang optimal)

## Aturan Penjadwalan (Constraints)

### 1. Dosen Struktural

#### Dekan & Wadek
- **Max SKS**: 6
- **Blocked Times**:
  - Senin 13:30-16:30
  - Selasa (full day untuk Dekan)
  - Rabu (full day)

#### Kaprodi, Sekprodi, KaUR
- **Max SKS**: 9
- **Blocked Times**:
  - Senin 13:30-16:30
  - Rabu (full day)

### 2. Dosen Tetap

- **Max SKS**: 12
- **Max Mata Kuliah**: 3
- **Max Kelas per Hari**: 3
- **Blocked Times**: Jumat pagi (08:00-12:00)

### 3. Dosen Tidak Tetap (LB)

- **Max SKS**: 18
- **Max Mata Kuliah**: 3
- **Hanya Mengajar**: Kamis, Jumat, Sabtu

### 4. Kelas Mahasiswa

- **Max Mata Kuliah per Hari**: 3
- **Jeda Antar Mata Kuliah**:
  - Gedung sama: minimal 15 menit
  - Gedung berbeda: minimal 30 menit + waktu tempuh
- **Tingkat 1**: Sebaiknya tidak ada kuliah Sabtu

### 5. Gedung

- **GKU**: Prioritas tingkat 1
  - Lantai 8-9: Hanya kelas internasional
- **TULT**: Tingkat 2 & 3
  - Lantai 9 & 15: Tingkat 2 & 3
- **Gedung Cacuk (B)**: Tingkat 4

### 6. Waktu

- **Jam Istirahat**: 11:30-13:00 tidak boleh dipakai
- **Durasi Kuliah**: Mengikuti SKS (2 atau 3 SKS)

## Optimasi

### Solution Score

Sistem menghitung score solusi untuk memilih yang terbaik:

- **Building changes**: +5 per perubahan gedung dalam 1 hari
- **Lower score = better solution**

### Pruning Strategies

1. **Constraint Propagation**: Sejak awal, constraint dicek untuk mengurangi search space
2. **Early Termination**: Stop jika sudah dapat solusi 100%
3. **Candidate Limiting**: Maksimal 20 candidate terbaik per assignment
4. **Backtrack Limit**: Maksimal 5000 backtrack untuk menghindari infinite loop

## Validasi Setelah Generate

Setelah jadwal dibuat, gunakan **ConstraintValidator** untuk memverifikasi:

```php
$validator = new ConstraintValidator();
$result = $validator->validateAll();

if ($result['valid']) {
    echo "Jadwal valid!";
} else {
    echo "Ditemukan " . $result['violation_count'] . " pelanggaran:";
    foreach ($result['violations'] as $violation) {
        echo $violation['message'] . "\n";
    }
}
```

## Performance

- **Time Complexity**: O(b^d) dimana b = branching factor, d = depth
- **Space Complexity**: O(d) untuk recursion stack
- **Optimizations**: 
  - Limit backtracking
  - Candidate limiting
  - Early stopping

## Troubleshooting

### Jika banyak assignment gagal ditempatkan:

1. **Cek jumlah ruangan**: Apakah cukup untuk semua kelas?
2. **Cek timeslot**: Apakah ada cukup slot waktu?
3. **Cek constraint**: Apakah terlalu ketat?
4. **Cek data**: Apakah semua data sudah benar?

### Jika generator sangat lambat:

1. Kurangi `$maxBacktracks`
2. Kurangi `maxCandidates` per assignment
3. Gunakan hanya greedy algorithm (hilangkan backtracking)

## Peningkatan di Masa Depan

1. **Constraint Learning**: Belajar dari solusi sebelumnya
2. **Parallel Processing**: Generate multiple solutions parallel
3. **OR-Tools CP-SAT**: Integrasi dengan solver profesional
4. **Machine Learning**: Prediksi constraint conflicts
5. **Incremental Scheduling**: Update jadwal tanpa regenerate semua

## Contoh Penggunaan

```php
// Generate jadwal
$scheduler = new ConstraintScheduler();
$result = $scheduler->generate('ganjil');

if ($result['ok']) {
    echo "Berhasil: " . $result['placed'] . " penempatan\n";
    
    // Validasi
    $validator = new ConstraintValidator();
    $validation = $validator->validateAll();
    
    if (!$validation['valid']) {
        echo "Peringatan: Ditemukan " . $validation['violation_count'] . " pelanggaran\n";
    }
}
```

