@extends('layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-1">Payroll</h2>
            <div class="text-muted">Total pendapatan = Gaji + Pulsa + Makan + Expense + Bonus + reimbursement periode payroll.</div>
        </div>
        <form method="GET" action="{{ route('hris.payroll') }}" class="d-flex gap-2">
            <input type="month" name="month" value="{{ $period->format('Y-m') }}" class="form-control">
            <button class="btn btn-outline-primary">Filter</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <strong>Periode {{ $period->translatedFormat('F Y') }}</strong>
                <div class="small text-muted">Reimbursement yang dihitung hanya klaim berstatus disetujui pada periode terpilih.</div>
            </div>
            <form method="POST" action="{{ route('hris.payroll.generate') }}" class="d-flex gap-2">
                @csrf
                <input type="hidden" name="month" value="{{ $period->format('Y-m') }}">
                <button class="btn btn-primary">
                    <i class="bi bi-calculator me-1"></i>Buat Payroll
                </button>
            </form>
        </div>
    </div>

    @php($payrollFields = [
        'base_salary' => 'Gaji',
        'communication_allowance' => 'Pulsa',
        'meal_allowance' => 'Makan',
        'expense_allowance' => 'Expense',
        'bonus_amount' => 'Bonus',
        'reimbursement_amount' => 'Reimbursement',
        'loan_deduction' => 'Potongan Pinjaman',
        'insurance_deduction' => 'Potongan Asuransi',
        'zakat_deduction' => 'Potongan Zakat',
    ])

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Rincian Payroll</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" style="min-width: 1650px">
                <thead class="table-light">
                    <tr>
                        <th>Pegawai</th><th>Hadir</th><th>Izin</th><th>Gaji</th><th>Pulsa</th><th>Makan</th><th>Expense</th>
                        <th>Bonus</th><th>Reimbursement</th><th>Pot. Pinjaman</th><th>Pot. Asuransi</th><th>Zakat</th>
                        <th>Total Pendapatan</th><th>Total Potongan</th><th>Bersih</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php($payrollFormId = 'payroll-form-'.$row->id)
                        <tr>
                            <td class="text-nowrap">{{ $row->employee?->employee_no ?: '-' }}<br>{{ $row->employee?->name ?: 'Pegawai dihapus' }}</td>
                            <td>{{ $row->attendance_days }}</td>
                            <td>{{ $row->leave_days }}</td>
                            @foreach($payrollFields as $field => $label)
                                <td>
                                    <input type="number" name="{{ $field }}" form="{{ $payrollFormId }}" value="{{ $row->{$field} }}"
                                        min="0" step="0.01" class="form-control form-control-sm" style="min-width: 120px" aria-label="{{ $label }}">
                                </td>
                            @endforeach
                            <td class="text-nowrap">Rp {{ number_format($row->grossTotal(), 0, ',', '.') }}</td>
                            <td class="text-nowrap">Rp {{ number_format($row->totalDeductions(), 0, ',', '.') }}</td>
                            <td class="text-nowrap fw-semibold">Rp {{ number_format($row->netTotal(), 0, ',', '.') }}</td>
                            <td class="text-nowrap">
                                <form id="{{ $payrollFormId }}" method="POST" action="{{ route('hris.payroll.update', $row) }}">
                                    @csrf @method('PUT')
                                    <button class="btn btn-sm btn-primary">Simpan</button>
                                </form>
                                <a href="{{ route('hris.payroll.slip', $row) }}" class="btn btn-sm btn-outline-secondary mt-1" target="_blank">Slip</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="16" class="text-center text-muted py-4">Belum ada payroll pada periode ini. Klik “Buat Payroll” setelah Master Gaji tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
