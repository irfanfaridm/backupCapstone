@extends('layouts.admin')
@section('title','Generate Jadwal')
@section('content')
    @php
        $lecturerCount = \App\Models\Models\Lecturer::whereHas('courses')->count();
        $courseClassCount = \App\Models\Models\CourseClass::count();
    @endphp
    
    @if($lecturerCount == 0)
        <div class="card" style="margin-bottom:16px; background:rgba(251,191,36,.1); border:1px solid rgba(251,191,36,.3);">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="font-size:20px;">⚠️</div>
                <div>
                    <div style="font-weight:600; margin-bottom:4px;">Belum ada Dosen dengan Mata Kuliah</div>
                    <div class="muted">Pastikan dosen sudah memiliki mata kuliah yang diampu di data dosen. Sistem akan otomatis generate jadwal dari kombinasi dosen + kelas mata kuliah.</div>
                    <a href="{{ route('admin.lecturers.index') }}" class="btn" style="margin-top:12px;">Kelola Dosen</a>
                </div>
            </div>
        </div>
    @endif
    
    @if(isset($timeslotsCount) && $timeslotsCount == 0)
        <div class="card" style="margin-bottom:16px; background:rgba(239,68,68,.1); border:1px solid rgba(239,68,68,.3);">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="font-size:20px;">❌</div>
                <div style="flex:1;">
                    <div style="font-weight:600; margin-bottom:4px; color:rgba(239,68,68,1);">Tidak ada Timeslot yang tersedia!</div>
                    <div class="muted" style="margin-bottom:12px;">
                        Sistem membutuhkan timeslot untuk membuat jadwal. Saat ini tidak ada timeslot yang dikonfigurasi.
                        <br><br><strong>Solusi:</strong> Klik tombol di bawah untuk membuat timeslot default (Senin-Jumat, 5 slot/hari).
                    </div>
                    <form method="POST" action="{{ route('admin.schedule.create-timeslots') }}" style="display:inline-block;">
                        @csrf
                        <button type="submit" class="btn" style="background:rgba(59,130,246,1);">
                            🕐 Buat Timeslot Default
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
    
    @if(isset($teachingAssignments) && $teachingAssignments->count() < 5)
        <div class="card" style="margin-bottom:16px; background:rgba(251,191,36,.1); border:1px solid rgba(251,191,36,.3);">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="font-size:20px;">⚠️</div>
                <div style="flex:1;">
                    <div style="font-weight:600; margin-bottom:4px;">Hanya {{ $teachingAssignments->count() }} TeachingAssignment yang ditemukan!</div>
                    <div class="muted" style="margin-bottom:12px;">
                        Sistem membutuhkan TeachingAssignment untuk membuat jadwal. Saat ini hanya ada {{ $teachingAssignments->count() }} TeachingAssignment untuk semester ganjil.
                        @if($studentClassesLevel1 > 0)
                            <br><br><strong>Quick Fix:</strong> Klik tombol di bawah untuk otomatis membuat CourseClass dan TeachingAssignment untuk semua kelas tingkat 1.
                        @endif
                    </div>
                    @if($studentClassesLevel1 > 0)
                        <form method="POST" action="{{ route('admin.schedule.prepare') }}" style="display:inline-block;">
                            @csrf
                            <input type="hidden" name="level" value="1">
                            <input type="hidden" name="semester_type" value="ganjil">
                            <button type="submit" class="btn" style="background:rgba(59,130,246,1);">
                                🚀 Quick Prepare: Buat untuk Semua Kelas Tingkat 1 (Ganjil)
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.schedule.prepare') }}" style="display:inline-block; margin-left:8px;">
                            @csrf
                            <input type="hidden" name="level" value="1">
                            <input type="hidden" name="semester_type" value="genap">
                            <button type="submit" class="btn secondary">
                                Buat untuk Semester Genap
                            </button>
                        </form>
                    @endif
                    <div style="margin-top:8px;">
                        <a href="{{ route('admin.teaching-assignments.index') }}" class="muted" style="text-decoration:underline;">Atau kelola TeachingAssignment manual →</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
    
    <div class="toolbar">
        <div>
            <div class="title">Generate Jadwal</div>
            <div class="muted">Susun jadwal otomatis berdasarkan constraint dasar. Sistem akan menggunakan data dosen dan mata kuliah yang sudah diinput.</div>
        </div>
        <form method="POST" action="{{ route('admin.schedule.generate') }}" id="generateForm" style="display: flex; gap: 10px; align-items: center;" onsubmit="this.querySelector('button[type=submit]').disabled=true; this.querySelector('button[type=submit]').innerHTML='Generating...';">
            @csrf
            <select name="semester_type" class="input" style="width: auto; min-width: 150px;" required>
                <option value="">Pilih Semester</option>
                <option value="ganjil" {{ old('semester_type') == 'ganjil' ? 'selected' : '' }}>Semester Ganjil (1,3,5,7)</option>
                <option value="genap" {{ old('semester_type') == 'genap' ? 'selected' : '' }}>Semester Genap (2,4,6,8)</option>
            </select>
            <button class="btn" type="submit" id="generateBtn">Generate Jadwal</button>
        </form>
    </div>
    @if(session('result'))
        @php($r = session('result'))
        <div class="card" style="margin-top:12px; background:rgba(34,197,94,.1); border:1px solid rgba(34,197,94,.3);">
            @if($r['ok'])
                <div style="font-weight:600; margin-bottom:8px;">✅ Berhasil membuat jadwal ({{ $r['placed'] ?? count($r['placements']) }} penempatan).</div>
                @if(isset($r['semester_type']))
                    <div class="muted" style="margin-bottom:8px;">Semester: {{ $r['semester_type'] === 'ganjil' ? 'Ganjil (1,3,5,7)' : 'Genap (2,4,6,8)' }}</div>
                @endif
                @if(isset($r['total_assignments']))
                    <div class="muted" style="margin-bottom:8px;">
                        Total TeachingAssignment: <strong>{{ $r['total_assignments'] }}</strong> | 
                        Berhasil ditempatkan: <strong style="color:rgba(34,197,94,1);">{{ $r['placed'] }}</strong> | 
                        Gagal ditempatkan: <strong style="color:rgba(239,68,68,1);">{{ $r['failed'] ?? 0 }}</strong>
                    </div>
                    @if($r['total_assignments'] > 0 && $r['placed'] < $r['total_assignments'])
                        <div style="margin-top:8px; padding:12px; background:rgba(251,191,36,.1); border-radius:4px; border-left:3px solid rgba(251,191,36,1);">
                            <div style="font-weight:600; margin-bottom:4px;">⚠️ Hanya {{ $r['placed'] }} dari {{ $r['total_assignments'] }} TeachingAssignment yang berhasil ditempatkan!</div>
                            <div style="font-size:13px;">
                                <strong>Kemungkinan penyebab:</strong>
                                <ul style="margin:4px 0; padding-left:20px;">
                                    <li>Dosen sudah mencapai SKS limit</li>
                                    <li>Terlalu banyak kombinasi Course × Class</li>
                                    <li>Constraint terlalu ketat (dosen, kelas, gedung, waktu)</li>
                                    <li>Tidak cukup ruangan/timeslot yang tersedia</li>
                                    <li>Banyak konflik waktu yang tidak bisa diselesaikan</li>
                                </ul>
                                <strong>Solusi:</strong> Cek apakah ada cukup ruangan dan timeslot. Jika perlu, relaksasi constraint atau tambah ruangan/timeslot.
                            </div>
                        </div>
                    @endif
                @endif
                @if(isset($r['failed_details']) && count($r['failed_details']) > 0)
                    <details style="margin-top:8px;">
                        <summary style="cursor:pointer; color:rgba(251,191,36,1); font-weight:600;">⚠️ Lihat detail yang gagal ({{ count($r['failed_details']) }})</summary>
                        <div style="margin-top:8px; padding:12px; background:rgba(0,0,0,.3); border-radius:8px; max-height:300px; overflow-y:auto;">
                            @foreach($r['failed_details'] as $fail)
                                <div style="font-size:13px; margin:8px 0; padding:10px; background:rgba(239,68,68,.1); border-radius:4px; border-left:3px solid rgba(239,68,68,.5);">
                                    <div style="font-weight:600; margin-bottom:4px;">
                                        • <strong>{{ $fail['lecturer'] ?? 'Unknown' }}</strong> - {{ $fail['course'] ?? 'Unknown' }}
                                        @if(isset($fail['course_class'])) <span style="color:rgba(148,163,184,1);">({{ $fail['course_class'] }})</span> @endif
                                        @if(isset($fail['class_name'])) <span style="color:rgba(148,163,184,1);">- {{ $fail['class_name'] }}</span> @endif
                                    </div>
                                    @if(isset($fail['reason']))
                                        <div style="font-size:12px; color:rgba(251,191,36,1); margin-top:4px; padding-left:16px;">
                                            Alasan: {{ $fail['reason'] }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
            @else
                <div style="font-weight:600; margin-bottom:8px;">❌ Gagal menempatkan sebagian penugasan.</div>
                <div class="muted">ID gagal: {{ $r['failed_assignment_id'] ?? '-' }}</div>
                <div class="muted">Sebagian jadwal tetap disimpan.</div>
            @endif
        </div>
    @endif
    @if(session('success'))
        <div class="card" style="margin-top:12px; background:rgba(34,197,94,.1); border:1px solid rgba(34,197,94,.3);">
            <div style="font-weight:600;">✅ {{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="card" style="margin-top:12px; background:rgba(239,68,68,.1); border:1px solid rgba(239,68,68,.3);">
            <div style="font-weight:600; color:rgba(239,68,68,1);">❌ {{ session('error') }}</div>
        </div>
    @endif
    
    @if($errors->any())
        <div class="card" style="margin-top:12px; background:rgba(239,68,68,.1); border:1px solid rgba(239,68,68,.3);">
            <div style="font-weight:600; color:rgba(239,68,68,1); margin-bottom:8px;">❌ Error Validasi:</div>
            <ul style="margin:0; padding-left:20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php(
        $items = \App\Models\Models\Schedule::with([
            'lecturer:id,name,kode_dosen',
            'courseClass:id,course_id,class_id,class_code',
            'courseClass.course:id,name,code',
            'courseClass.studentClass:id,name,level',
            'room:id,building_id,code,capacity',
            'room.building:id,code,name',
            'timeslot:id,day,start_time,end_time'
        ])->select('id', 'lecturer_id', 'course_class_id', 'room_id', 'timeslot_id')
            ->orderByDesc('id')->limit(50)->get()
    )
    <div class="card" style="margin-top:12px;">
        <div class="title">Jadwal Terbaru</div>
        <table class="table" style="margin-top:10px;">
            <thead>
            <tr>
                <th>Hari</th>
                <th>Waktu</th>
                <th>Dosen</th>
                <th>Mata Kuliah</th>
                <th>Kelas</th>
                <th>Ruang</th>
                <th style="width:100px">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($items as $it)
                <tr>
                    <td>{{ $it->timeslot?->day }}</td>
                    <td>{{ $it->timeslot?->start_time }} - {{ $it->timeslot?->end_time }}</td>
                    <td>{{ $it->lecturer?->name ?? $it->assignment?->lecturer?->name }}</td>
                    <td>{{ $it->courseClass?->course?->name ?? $it->assignment?->courseClass?->course?->name }}</td>
                    <td>{{ $it->courseClass?->studentClass?->name ?? $it->assignment?->courseClass?->studentClass?->name ?? '-' }}</td>
                    <td>{{ $it->room?->building?->code }}-{{ $it->room?->code }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.schedule.destroy', $it) }}" style="display:inline">
                            @csrf @method('DELETE')
                            <button class="btn secondary" onclick="return confirm('Hapus jadwal ini?')" style="padding: 6px 10px; font-size: 12px;">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">Belum ada jadwal.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
