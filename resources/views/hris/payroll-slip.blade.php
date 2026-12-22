@extends('layouts.app')

@push('styles')
    <style>
        @media print {
            .app-header, .app-sidebar, .app-footer, .print-actions { display: none !important; }
            .app-main { margin-left: 0 !important; }
            .app-content { padding: 0 !important; }
            .card { border: 0 !important; box-shadow: none !important; }
        }
    </style>
@endpush

@section('content')
    @php
        $components = [
            'Gaji' => $payroll->base_salary,
            'Pulsa' => $payroll->communication_allowance,
            'Makan' => $payroll->meal_allowance,
            'Expense' => $payroll->expense_allowance,
            'Bonus' => $payroll->bonus_amount,
            'Reimbursement' => $payroll->reimbursement_amount,
        ];
        $deductionComponents = [
            'Potongan Pinjaman' => $payroll->loan_deduction,
            'Potongan Asuransi' => $payroll->insurance_deduction,
            'Potongan Zakat' => $payroll->zakat_deduction,
        ];
    @endphp
    <div class="d-flex justify-content-between align-items-center mb-3 print-actions">
        <h2 class="mb-0">Slip Payroll</h2>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
                <div>
                    <h4 class="mb-1">Slip Gaji</h4>
                    <div class="text-muted">{{ $payroll->period->translatedFormat('F Y') }}</div>
                </div>
                <div class="text-end">
                    <strong>{{ $payroll->employee?->name ?: 'Pegawai dihapus' }}</strong><br>
                    <span class="text-muted">{{ $payroll->employee?->employee_no ?: '-' }}</span>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-md-7">
                    <h6>Pendapatan</h6>
                    <table class="table table-sm">
                        @foreach($components as $label => $amount)
                            <tr><td>{{ $label }}</td><td class="text-end">Rp {{ number_format($amount, 0, ',', '.') }}</td></tr>
                        @endforeach
                        <tr class="table-light fw-semibold"><td>Total Pendapatan</td><td class="text-end">Rp {{ number_format($payroll->grossTotal(), 0, ',', '.') }}</td></tr>
                    </table>
                </div>
                <div class="col-md-5">
                    <h6>Potongan</h6>
                    <table class="table table-sm">
                        @foreach($deductionComponents as $label => $amount)
                            <tr><td>{{ $label }}</td><td class="text-end">Rp {{ number_format($amount, 0, ',', '.') }}</td></tr>
                        @endforeach
                        <tr class="table-light fw-semibold"><td>Total Potongan</td><td class="text-end">Rp {{ number_format($payroll->totalDeductions(), 0, ',', '.') }}</td></tr>
                    </table>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-md-7 text-muted">Kehadiran: {{ $payroll->attendance_days }} hari &middot; Izin disetujui: {{ $payroll->leave_days }} hari</div>
                <div class="col-md-5 text-md-end fs-5 fw-bold">Gaji Bersih: Rp {{ number_format($payroll->netTotal(), 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
@endsection
