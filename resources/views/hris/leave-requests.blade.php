@extends('layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-1">Pengajuan Izin</h2>
            <div class="text-muted">Catat pengajuan pegawai dan kelola status persetujuannya.</div>
        </div>
        <form method="GET" action="{{ route('hris.leave-requests') }}" class="d-flex gap-2">
            <input type="month" name="month" value="{{ $period->format('Y-m') }}" class="form-control">
            <button class="btn btn-outline-primary">Filter</button>
        </form>
    </div>

    <div class="card card-outline card-primary mb-3">
        <div class="card-header fw-semibold">Input Pengajuan</div>
        <div class="card-body">
            @if($employees->isEmpty())
                <div class="alert alert-warning mb-0">Belum ada pegawai aktif. Tambahkan pegawai terlebih dahulu.</div>
            @else
                <form method="POST" action="{{ route('hris.leave-requests.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Pegawai</label>
                            <select name="employee_id" class="form-select" required>
                                <option value="">Pilih pegawai</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->employee_no }} - {{ $employee->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Jenis</label>
                            <select name="leave_type" class="form-select" required>
                                @foreach(['izin' => 'Izin', 'sakit' => 'Sakit', 'cuti' => 'Cuti'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('leave_type', 'izin') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" name="start_date" class="form-control" required value="{{ old('start_date', now()->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="date" name="end_date" class="form-control" required value="{{ old('end_date', now()->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Alasan</label>
                            <input name="reason" class="form-control" maxlength="2000" required value="{{ old('reason') }}">
                        </div>
                        <div class="col-12 text-end">
                            <button class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Simpan Pengajuan</button>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Daftar Pengajuan {{ $period->translatedFormat('F Y') }}</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Pegawai</th><th>Jenis</th><th>Periode</th><th>Alasan</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->employee?->employee_no ?: '-' }}<br>{{ $row->employee?->name ?: 'Pegawai dihapus' }}</td>
                            <td>{{ ucfirst($row->leave_type) }}</td>
                            <td>{{ $row->start_date->format('d/m/Y') }} - {{ $row->end_date->format('d/m/Y') }}</td>
                            <td>{{ $row->reason }}</td>
                            <td>
                                @php($leaveStatusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'])
                                <span class="badge text-bg-{{ $row->status === 'approved' ? 'success' : ($row->status === 'rejected' ? 'danger' : 'warning') }}">
                                    {{ $leaveStatusLabels[$row->status] ?? $row->status }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('hris.leave-requests.status', $row) }}" class="d-inline-flex gap-1">
                                    @csrf @method('PATCH')
                                    <select name="status" class="form-select form-select-sm" aria-label="Status pengajuan">
                                        @foreach(['pending' => 'Menunggu', 'approved' => 'Setujui', 'rejected' => 'Tolak'] as $value => $label)
                                            <option value="{{ $value }}" @selected($row->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary">Ubah</button>
                                </form>
                                <form method="POST" action="{{ route('hris.leave-requests.delete', $row) }}" class="d-inline" onsubmit="return confirm('Hapus pengajuan ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
