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
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="me-auto">
                <strong>Periode {{ $period->translatedFormat('F Y') }}</strong>
                <div class="small text-muted">Absensi dan izin tidak memengaruhi perhitungan gaji. Reimbursement dicairkan melalui payroll.</div>
            </div>
            <form method="POST" action="{{ route('hris.payroll.generate') }}" class="d-flex justify-content-end gap-2 ms-auto w-auto flex-shrink-0">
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
            <table id="payrollTable" class="table table-sm table-hover align-middle mb-0 w-100" style="min-width: 1450px">
                <thead class="table-light">
                    <tr>
                        <th>Pegawai</th><th>Gaji</th><th>Pulsa</th><th>Makan</th><th>Expense</th>
                        <th>Bonus</th><th>Reimbursement</th><th>Pot. Pinjaman</th><th>Pot. Asuransi</th><th>Zakat</th>
                        <th>Total Pendapatan</th><th>Total Potongan</th><th>Bersih</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        @php($payrollFormId = 'payroll-form-'.$row->id)
                        <tr>
                            <td class="text-nowrap">{{ $row->employee?->employee_no ?: '-' }}<br>{{ $row->employee?->name ?: 'Pegawai dihapus' }}</td>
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
                                <div class="d-grid gap-1" style="width: 92px">
                                <form id="{{ $payrollFormId }}" method="POST" action="{{ route('hris.payroll.update', $row) }}" class="mb-0">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-save me-1"></i>Simpan</button>
                                </form>
                                <a href="{{ route('hris.payroll.slip', $row) }}" class="btn btn-sm btn-outline-secondary w-100" target="_blank" rel="noopener"><i class="bi bi-printer me-1"></i>Slip</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.DataTable) {
                new DataTable('#payrollTable', {
                    responsive: true,
                    autoWidth: false,
                    pageLength: 25,
                    order: [[0, 'asc']],
                    language: {
                        emptyTable: 'Belum ada payroll pada periode ini.',
                        search: 'Cari:',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                        infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                        zeroRecords: 'Data tidak ditemukan',
                        paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' }
                    }
                });
            }
        });
    </script>
@endpush
