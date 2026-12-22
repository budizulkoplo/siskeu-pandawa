@extends('layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-1">Bonus</h2>
            <div class="text-muted">Catat bonus pegawai berdasarkan periode penggajian.</div>
        </div>
        <form method="GET" action="{{ route('hris.bonuses') }}" class="d-flex gap-2">
            <input type="month" name="month" value="{{ $period->format('Y-m') }}" class="form-control">
            <button class="btn btn-outline-primary">Filter</button>
        </form>
    </div>

    <div class="card card-outline card-primary mb-3">
        <div class="card-header fw-semibold">{{ $editBonus ? 'Ubah Bonus' : 'Input Bonus' }}</div>
        <div class="card-body">
            @if($employees->isEmpty())
                <div class="alert alert-warning mb-0">Belum ada pegawai aktif. Tambahkan pegawai terlebih dahulu.</div>
            @else
                <form method="POST" action="{{ route('hris.bonuses.save') }}">
                    @csrf
                    <input type="hidden" name="id" value="{{ old('id', $editBonus?->id) }}">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Pegawai</label>
                            <select name="employee_id" class="form-select" required>
                                <option value="">Pilih pegawai</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected(old('employee_id', $editBonus?->employee_id) == $employee->id)>{{ $employee->employee_no }} - {{ $employee->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Periode</label>
                            <input type="month" name="period" class="form-control" required value="{{ old('period', $editBonus?->period?->format('Y-m') ?: $period->format('Y-m')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Keterangan</label>
                            <input name="description" class="form-control" maxlength="255" required value="{{ old('description', $editBonus?->description) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Nominal</label>
                            <input type="number" name="amount" min="0.01" step="0.01" class="form-control" required value="{{ old('amount', $editBonus?->amount) }}">
                        </div>
                        <div class="col-md-1 d-flex align-items-end gap-2">
                            <button class="btn btn-primary">{{ $editBonus ? 'Simpan' : 'Tambah' }}</button>
                        </div>
                        @if($editBonus)
                            <div class="col-12 text-end"><a href="{{ route('hris.bonuses', ['month' => $period->format('Y-m')]) }}" class="btn btn-light btn-sm">Batal</a></div>
                        @endif
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Bonus {{ $period->translatedFormat('F Y') }}</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Pegawai</th><th>Keterangan</th><th>Nominal</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->employee?->employee_no ?: '-' }}<br>{{ $row->employee?->name ?: 'Pegawai dihapus' }}</td>
                            <td>{{ $row->description }}</td>
                            <td>Rp {{ number_format($row->amount, 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('hris.bonuses', ['month' => $period->format('Y-m'), 'edit' => $row->id]) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                                <form method="POST" action="{{ route('hris.bonuses.delete', $row) }}" class="d-inline" onsubmit="return confirm('Hapus bonus ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada bonus pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
