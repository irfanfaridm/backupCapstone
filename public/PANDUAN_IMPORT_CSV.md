# Panduan Import CSV

File-file CSV contoh ini dapat digunakan untuk menguji fitur import di sistem penjadwalan perkuliahan.

## File yang Tersedia

### 1. `contoh_import_dosen.csv`
Format lengkap untuk import dosen dengan semua kolom.

**Kolom:**
- `kode_dosen` (wajib): Kode unik dosen
- `nama` (wajib): Nama lengkap dosen
- `jenis` (opsional): struktural, biasa, atau tidak_tetap (default: biasa)
- `max_sks` (opsional): Maksimal SKS (default: 12)
- `max_courses_per_day` (opsional): Maksimal kelas per hari (default: 3)
- `mata_kuliah` (opsional): Kode mata kuliah dipisah koma (contoh: IF101,IF102)

**Contoh:**
```csv
kode_dosen,nama,jenis,max_sks,max_courses_per_day,mata_kuliah
DSN001,Dr. Ahmad Setiawan,biasa,12,3,IF101,IF102
```

### 2. `contoh_import_dosen_sederhana.csv`
Format minimal untuk import dosen (hanya kode dan nama).

**Kolom:**
- `kode` (wajib): Kode dosen
- `nama` (wajib): Nama dosen

**Catatan:** Kolom lain akan menggunakan nilai default.

### 3. `contoh_import_mata_kuliah.csv`
Format untuk import mata kuliah.

**Kolom:**
- `kode` (wajib): Kode mata kuliah
- `nama` (wajib): Nama mata kuliah
- `sks` (wajib): Jumlah SKS (1-6)
- `semester` (wajib): Semester (1-8)
- `koordinator_kode` (opsional): Kode dosen koordinator

**Contoh:**
```csv
kode,nama,sks,semester,koordinator_kode
IF101,Pemrograman Dasar,3,1,DSN001
```

### 4. `contoh_import_kelas.csv`
Format untuk import kelas berdasarkan PRODI, Angkatan, dan Tipe Kelas.

**Kolom:**
- `prodi` (wajib): Program Study, contoh: "S1 SISTEM INFORMASI"
- `angkatan` (wajib): Tahun masuk mahasiswa (2000-2100)
- `tipe_kelas` (wajib): Tipe kelas - REG (Regular), INT (International), atau EKSTENSI (Extension)
- `jumlah_aktif` (wajib): Jumlah mahasiswa aktif (default: 0)
- `jumlah_cuti` (wajib): Jumlah mahasiswa cuti (default: 0)

**Contoh:**
```csv
prodi,angkatan,tipe_kelas,jumlah_aktif,jumlah_cuti
S1 SISTEM INFORMASI,2020,REG,304,1
S1 SISTEM INFORMASI,2020,INT,4,0
S1 SISTEM INFORMASI,2020,EKSTENSI,32,0
```

**Catatan:** Total Mahasiswa akan otomatis dihitung dari jumlah_aktif + jumlah_cuti. Jika kelas dengan kombinasi prodi, angkatan, dan tipe_kelas yang sama sudah ada, data akan diupdate.

### 5. `contoh_import_ruangan.csv`
Format untuk import ruangan.

**Kolom:**
- `gedung` (wajib): Nama gedung (akan dibuat otomatis jika belum ada)
- `kode` (wajib): Kode ruangan
- `kapasitas` (wajib): Kapasitas ruangan

**Contoh:**
```csv
gedung,kode,kapasitas
GKU,R101,50
```

**Catatan:** Jika gedung belum ada di sistem, akan dibuat otomatis dengan kode yang di-generate.

## Cara Menggunakan

1. **Buka halaman modul** yang ingin diimport (Dosen, Mata Kuliah, Kelas, atau Ruangan)
2. **Klik tombol "Upload CSV/Excel"**
3. **Pilih file CSV** dari folder `public/`
4. **File akan otomatis terupload** dan data akan diimport

## Tips

- **Urutan Import:** Disarankan import dalam urutan:
  1. Dosen (karena dibutuhkan untuk koordinator mata kuliah)
  2. Mata Kuliah (karena dibutuhkan untuk relasi dosen-mata kuliah)
  3. Kelas
  4. Ruangan

- **Format Header:** Header bisa menggunakan huruf besar/kecil, dengan atau tanpa spasi
  - `kode_dosen` = `Kode Dosen` = `kode` = `Kode`
  - `nama` = `Nama` = `name` = `Name`

- **Data yang Sudah Ada:** Jika kode/identifier sudah ada, data akan diupdate, bukan dibuat duplikat

- **Error Handling:** Jika ada error, sistem akan menampilkan baris yang error dan tetap melanjutkan import data yang valid

## Troubleshooting

- **Error "Gedung tidak ditemukan":** Sistem akan otomatis membuat gedung baru
- **Error "Kode Dosen dan Nama wajib diisi":** Pastikan kolom kode dan nama tidak kosong
- **Error "SKS harus antara 1-6":** Pastikan nilai SKS valid
- **Error "Semester harus antara 1-8":** Pastikan nilai semester valid





