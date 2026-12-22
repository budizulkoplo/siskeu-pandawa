@extends('layouts.app')

@section('content')
    <div class="mb-3">
        <h2 class="mb-1">Master Gaji</h2>
        <div class="text-muted">Payroll menghitung Gaji + Pulsa + Makan + Expense. Data yang berlaku saat payroll dibuat akan disalin sebagai snapshot.</div>
    </div>

    <div class="card card-outline card-primary mb-3">
        <div class="card-header fw-semibold">{{ $editSalary ? 'Ubah Master Gaji' : 'Tambah Master Gaji' }}</div>
        <div class="card-body">
            @if($employees->isEmpty())
                <div class="alert alert-warning mb-0">Belum ada pegawai aktif. Tambahkan pegawai terlebih dahulu.</div>
            @else
                @php($salaryFields = [
                    'base_salary' => 'Gaji',
                    'communication_allowance' => 'Pulsa',
                    'meal_allowance' => 'Makan',
                    'expense_allowance' => 'Expense',
                    'insurance_deduction' => 'Potongan Asuransi',
                ])
                <form method="POST" action="{{ route('hris.salary-master.save') }}">
                    @csrf
                    <input type="hidden" name="id" value="{{ old('id', $editSalary?->id) }}">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Pegawai</label>
                            <select name="employee_id" class="form-select" required>
                                <option value="">Pilih pegawai</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected(old('employee_id', $editSalary?->employee_id) == $employee->id)>{{ $employee->employee_no }} - {{ $employee->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Berlaku Mulai</label>
                            <input type="date" name="effective_date" class="form-control" required
                                value="{{ old('effective_date', $editSalary?->effective_date?->format('Y-m-d') ?: now()->format('Y-m-d')) }}">
                        </div>
                        @foreach($salaryFields as $field => $label)
                            <div class="col-md-3">
                                <label class="form-label">{{ $label }}</label>
                                <input type="number" name="{{ $field }}" min="0" step="0.01" class="form-control" required
                                    value="{{ old($field, $editSalary ? $editSalary->{$field} : '') }}">
                            </div>
                        @endforeach
                        <div class="col-md-3">
                            <label class="form-label">Verifikasi</label>
                            <select name="verified" class="form-select">
                                <option value="0" @selected(old('verified', (int) ($editSalary?->verified ?? false)) == 0)>Belum diverifikasi</option>
                                <option value="1" @selected(old('verified', (int) ($editSalary?->verified ?? false)) == 1)>Terverifikasi</option>
                            </select>
                        </div>
                        <div class="col-12 d-flex justify-content-end gap-2">
                            @if($editSalary)
                                <a href="{{ route('hris.salary-master') }}" class="btn btn-light">Batal</a>
                            @endif
                            <button class="btn btn-primary">{{ $editSalary ? 'Simpan Perubahan' : 'Tambah Master Gaji' }}</button>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Riwayat Master Gaji</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Pegawai</th><th>Berlaku Mulai</th><th>Gaji</th><th>Pulsa</th><th>Makan</th><th>Expense</th><th>Total Komponen</th><th>Potongan Asuransi</th><th>Verifikasi</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php($componentTotal = $row->base_salary + $row->communication_allowance + $row->meal_allowance + $row->expense_allowance)
                        <tr>
                            <td>{{ $row->employee?->employee_no ?: '-' }}<br>{{ $row->employee?->name ?: 'Pegawai dihapus' }}</td>
                            <td>{{ $row->effective_date->format('d/m/Y') }}</td>
                            <td>Rp {{ number_format($row->base_salary, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($row->communication_allowance, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($row->meal_allowance, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($row->expense_allowance, 0, ',', '.') }}</td>
                            <td class="fw-semibold">Rp {{ number_format($componentTotal, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($row->insurance_deduction, 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $row->verified ? 'success' : 'secondary' }}">{{ $row->verified ? 'Terverifikasi' : 'Belum' }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('hris.salary-master', ['edit' => $row->id]) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                                <form method="POST" action="{{ route('hris.salary-master.delete', $row) }}" class="d-inline" onsubmit="return confirm('Hapus data master gaji ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">Belum ada master gaji.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
