@extends('layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-1">Data Absensi</h2>
            <div class="text-muted">Pencatatan absensi pegawai secara manual.</div>
        </div>
        <form method="GET" action="{{ route('hris.attendance') }}" class="d-flex gap-2">
            <input type="month" name="month" value="{{ $period->format('Y-m') }}" class="form-control">
            <button class="btn btn-outline-primary">Filter</button>
        </form>
    </div>

    <div class="card card-outline card-primary mb-3">
        <div class="card-header fw-semibold">{{ $editAttendance ? 'Ubah Absensi' : 'Input Absensi' }}</div>
        <div class="card-body">
            @if($employees->isEmpty())
                <div class="alert alert-warning mb-0">Belum ada pegawai aktif. Tambahkan pegawai terlebih dahulu.</div>
            @else
                <form method="POST" action="{{ route('hris.attendance.save') }}">
                    @csrf
                    <input type="hidden" name="id" value="{{ old('id', $editAttendance?->id) }}">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Pegawai</label>
                            <select name="employee_id" class="form-select" required>
                                <option value="">Pilih pegawai</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected(old('employee_id', $editAttendance?->employee_id) == $employee->id)>
                                        {{ $employee->employee_no }} - {{ $employee->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="attendance_date" class="form-control" required
                                value="{{ old('attendance_date', $editAttendance?->attendance_date?->format('Y-m-d') ?: now()->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Jam Masuk</label>
                            <input type="time" name="time_in" class="form-control" value="{{ old('time_in', $editAttendance?->time_in ? substr($editAttendance->time_in, 0, 5) : '') }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Jam Pulang</label>
                            <input type="time" name="time_out" class="form-control" value="{{ old('time_out', $editAttendance?->time_out ? substr($editAttendance->time_out, 0, 5) : '') }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                @foreach(['present' => 'Hadir', 'absent' => 'Tidak Hadir', 'sick' => 'Sakit', 'leave' => 'Izin/Cuti'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $editAttendance?->status ?: 'present') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-10">
                            <label class="form-label">Catatan</label>
                            <input name="notes" class="form-control" maxlength="2000" value="{{ old('notes', $editAttendance?->notes) }}">
                        </div>
                        <div class="col-md-2 d-flex align-items-end gap-2">
                            <button class="btn btn-primary">{{ $editAttendance ? 'Simpan' : 'Tambah' }}</button>
                            @if($editAttendance)
                                <a href="{{ route('hris.attendance', ['month' => $period->format('Y-m')]) }}" class="btn btn-light">Batal</a>
                            @endif
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Absensi {{ $period->translatedFormat('F Y') }}</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Tanggal</th><th>No. Pegawai</th><th>Nama</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Catatan</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->attendance_date->format('d/m/Y') }}</td>
                            <td>{{ $row->employee?->employee_no ?: '-' }}</td>
                            <td>{{ $row->employee?->name ?: 'Pegawai dihapus' }}</td>
                            <td>{{ $row->time_in ? substr($row->time_in, 0, 5) : '-' }}</td>
                            <td>{{ $row->time_out ? substr($row->time_out, 0, 5) : '-' }}</td>
                            <td>
                                @php($statusLabels = ['present' => 'Hadir', 'absent' => 'Tidak Hadir', 'sick' => 'Sakit', 'leave' => 'Izin/Cuti'])
                                {{ $statusLabels[$row->status] ?? $row->status }}
                            </td>
                            <td>{{ $row->notes ?: '-' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('hris.attendance', ['month' => $period->format('Y-m'), 'edit' => $row->id]) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                                <form method="POST" action="{{ route('hris.attendance.delete', $row) }}" class="d-inline" onsubmit="return confirm('Hapus data absensi ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data absensi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
