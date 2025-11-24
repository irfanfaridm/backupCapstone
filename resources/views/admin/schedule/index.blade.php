@extends('layouts.admin')
@section('title','Generate Jadwal')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Generate Jadwal</div>
            <div class="muted">Susun jadwal otomatis berdasarkan constraint dasar.</div>
        </div>
        <form method="POST" action="{{ route('admin.schedule.generate') }}" style="display: flex; gap: 10px; align-items: center;">@csrf
            <select name="semester_type" class="input" style="width: auto; min-width: 150px;" required>
                <option value="">Pilih Semester</option>
                <option value="ganjil" {{ old('semester_type') == 'ganjil' ? 'selected' : '' }}>Semester Ganjil (1,3,5,7)</option>
                <option value="genap" {{ old('semester_type') == 'genap' ? 'selected' : '' }}>Semester Genap (2,4,6,8)</option>
            </select>
            <button class="btn" type="submit">Generate Jadwal</button>
        </form>
    </div>
    @if(session('result'))
        @php($r = session('result'))
        <div class="card" style="margin-top:12px;">
            @if($r['ok'])
                <div>Berhasil membuat jadwal ({{ count($r['placements']) }} penempatan).</div>
                @if(isset($r['semester_type']))
                    <div class="muted">Semester: {{ $r['semester_type'] === 'ganjil' ? 'Ganjil (1,3,5,7)' : 'Genap (2,4,6,8)' }}</div>
                @endif
            @else
                <div>Gagal menempatkan sebagian penugasan. ID gagal: {{ $r['failed_assignment_id'] ?? '-' }}</div>
                <div class="muted">Sebagian jadwal tetap disimpan.</div>
            @endif
        </div>
    @endif
    @if(session('success'))<div class="muted" style="margin-top:12px;">{{ session('success') }}</div>@endif

    @php(
        $items = \App\Models\Models\Schedule::with(['assignment.lecturer','assignment.courseClass.course','assignment.courseClass.studentClass','room.building','timeslot'])
            ->orderByDesc('id')->limit(100)->get()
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
                    <td>{{ $it->assignment?->lecturer?->name }}</td>
                    <td>{{ $it->assignment?->courseClass?->course?->name }}</td>
                    <td>{{ $it->assignment?->courseClass?->studentClass?->name ?? '-' }}</td>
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
