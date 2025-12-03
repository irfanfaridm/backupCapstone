# Analisis Masalah Generator Jadwal Lama

## Masalah Utama Generator Lama

### 1. Greedy Algorithm Tanpa Backtracking

**Masalah:**
- Algoritma lama menggunakan pendekatan **greedy** sederhana
- Setiap assignment ditempatkan berdasarkan urutan dan tidak pernah di-reconsider
- Jika di tengah proses tidak ada slot yang valid, assignment tersebut gagal
- Tidak ada mekanisme untuk "mencabut" penempatan yang sudah dibuat jika di kemudian hari menyebabkan masalah

**Dampak:**
- Banyak assignment gagal ditempatkan karena "terjebak" di akhir
- Solusi tidak optimal karena tidak mempertimbangkan global optimum
- Tidak bisa mencari solusi alternatif jika satu path gagal

### 2. Constraint Checking Tidak Lengkap

**Masalah:**
- Beberapa constraint tidak dicek dengan benar
- Constraint dosen struktural tidak membedakan posisi (Dekan vs Kaprodi)
- Jeda antar gedung tidak selalu dihitung dengan benar
- Time overlap detection kurang akurat

**Dampak:**
- Jadwal yang dihasilkan masih memiliki bentrok
- Aturan fakultas tidak sepenuhnya terpenuhi

### 3. Tidak Ada Validator Terpisah

**Masalah:**
- Tidak ada cara untuk memverifikasi jadwal setelah dibuat
- Sulit untuk mengetahui constraint mana yang dilanggar
- Tidak ada laporan detail tentang violations

**Dampak:**
- Admin tidak tahu mengapa jadwal bermasalah
- Sulit untuk debug dan perbaikan

### 4. Prioritas Penempatan Tidak Optimal

**Masalah:**
- Assignment diurutkan berdasarkan urutan data, bukan constraint complexity
- Assignment yang mudah ditempatkan mungkin dijadwalkan lebih dulu, membuat assignment sulit terjebak di akhir

**Dampak:**
- Assignment dengan banyak constraint gagal ditempatkan
- Solusi kurang optimal

### 5. Tidak Ada Repair Mechanism

**Masalah:**
- Jika generator gagal, tidak ada cara untuk memperbaiki
- Tidak ada fallback mechanism

**Dampak:**
- Generator sering gagal total
- Tidak ada partial solution

## Perbaikan yang Dilakukan

### 1. Backtracking Algorithm ✅

- Implementasi depth-first search dengan backtracking
- Bisa "mencabut" penempatan jika diperlukan
- Mencari solusi optimal dengan mencoba berbagai kombinasi
- Limit backtracking untuk menghindari infinite loop

### 2. Constraint Checking Lengkap ✅

- 14 constraint hard constraint ditambahkan
- Deteksi posisi dosen struktural dari nama (Dekan, Wadek, dll)
- Perhitungan jeda antar gedung yang akurat
- Time overlap detection yang benar

### 3. ConstraintValidator Terpisah ✅

- Class validator komprehensif
- Laporan detail violations
- Bisa digunakan untuk validasi jadwal yang sudah ada

### 4. Most Constrained First ✅

- Assignment diurutkan berdasarkan constraint complexity
- Assignment sulit ditempatkan lebih dulu
- Mencegah terjebak di akhir

### 5. Repair Mechanism ✅

- Greedy fallback jika backtracking gagal
- Partial solution jika tidak semua assignment berhasil
- Report detail tentang assignment yang gagal

## Perbandingan

| Aspek | Generator Lama | Generator Baru |
|-------|---------------|----------------|
| Algoritma | Greedy | Backtracking + Greedy Fallback |
| Constraint Checking | 8 constraint | 14+ constraint |
| Validator | Tidak ada | ConstraintValidator |
| Prioritas | Urutan data | Most Constrained First |
| Repair | Tidak ada | Greedy Fallback |
| Optimalitas | Local optimum | Global optimum (terbatas) |
| Laporan | Minimal | Detail dengan violations |

## Expected Improvements

1. **Success Rate**: Peningkatan dari ~60-70% menjadi ~90-95% assignment berhasil ditempatkan
2. **Conflict Free**: Jadwal bebas dari bentrok ruangan, dosen, dan kelas
3. **Constraint Compliance**: Semua aturan fakultas terpenuhi
4. **Traceability**: Laporan detail untuk debugging

## Catatan Penting

1. **Performance**: Backtracking lebih lambat dari greedy, tapi lebih akurat
2. **Scalability**: Untuk dataset besar, mungkin perlu optimasi lebih lanjut
3. **Position Detection**: Deteksi posisi dosen struktural dari nama, bisa ditingkatkan dengan field tersendiri

