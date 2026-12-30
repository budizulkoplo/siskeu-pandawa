@extends('layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-1">Reimbursement Pegawai</h2>
            <div class="text-muted">Reimbursement dicatat admin dan dicairkan bersama payroll sesuai periode.</div>
        </div>
        <form method="GET" action="{{ route('reimbursements.index') }}" class="d-flex gap-2">
            <input type="month" name="month" class="form-control" value="{{ $month }}" aria-label="Bulan penggajian">
            <button class="btn btn-outline-primary">Tampilkan</button>
        </form>
    </div>

    <div class="card card-outline card-primary mb-3">
        <div class="card-header fw-semibold">Input Reimbursement</div>
        <form method="POST" action="{{ route('reimbursements.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="employeeId">Pegawai *</label>
                        <select id="employeeId" name="employee_id" class="form-select" required>
                            <option value="">Pilih pegawai</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>{{ $employee->employee_no }} - {{ $employee->name }}</option>
                            @endforeach
                        </select>
                        @if($employees->isEmpty())
                            <small class="text-danger">Belum ada pegawai aktif. Tambahkan pegawai di <a href="{{ route('master.pegawai') }}">Master Pegawai</a>.</small>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="expenseDate">Tanggal Pengeluaran *</label>
                        <input id="expenseDate" type="date" name="expense_date" class="form-control" value="{{ old('expense_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="claimPayrollMonth">Periode Payroll *</label>
                        <input id="claimPayrollMonth" type="month" name="payroll_month" class="form-control" value="{{ old('payroll_month', $month) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="claimCategory">Kategori *</label>
                        <select id="claimCategory" name="category" class="form-select" required>
                            <option value="">Pilih kategori</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="claimPurpose">Keperluan *</label>
                        <input id="claimPurpose" name="purpose" class="form-control" maxlength="255" value="{{ old('purpose') }}" placeholder="Contoh: Transport kunjungan ke customer" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="claimDescription">Detail Pengeluaran *</label>
                        <textarea id="claimDescription" name="description" class="form-control" rows="2" maxlength="3000" placeholder="Rincian kegiatan, lokasi, dan item yang diklaim" required>{{ old('description') }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="claimAmount">Nominal (Rp) *</label>
                        <input id="claimAmount" type="number" name="amount" class="form-control" min="0.01" step="0.01" value="{{ old('amount') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="receiptReference">No. Bukti / Kwitansi</label>
                        <input id="receiptReference" name="receipt_reference" class="form-control" maxlength="120" value="{{ old('receipt_reference') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="receipt">Upload Bukti Nota *</label>
                        <input id="receipt" type="file" name="receipt" class="form-control" accept="image/jpeg,image/png,application/pdf" required>
                        <small class="form-text text-muted">Format JPG, PNG, atau PDF; maksimal 5 MB.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="claimNotes">Catatan</label>
                        <input id="claimNotes" name="notes" class="form-control" maxlength="2000" value="{{ old('notes') }}">
                    </div>
                </div>
            </div>
            <div class="card-footer text-end">
                <button class="btn btn-primary" @disabled($employees->isEmpty())><i class="bi bi-save me-1"></i>Simpan Reimbursement</button>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Ringkasan Reimbursement Payroll {{ \Illuminate\Support\Carbon::parse($payrollMonth)->translatedFormat('F Y') }}</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Pegawai</th><th class="text-end">Total Reimbursement</th></tr></thead>
                <tbody>
                    @forelse($summary as $row)
                        <tr>
                            <td>{{ $row['employee']?->name ?: 'Pegawai nonaktif' }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format((float) $row['total'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-muted py-3">Belum ada reimbursement pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if($summary->isNotEmpty())
                    <tfoot class="table-light">
                        <tr><th>Total</th><th class="text-end">Rp {{ number_format((float) $summary->sum('total'), 0, ',', '.') }}</th></tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="card-footer small text-muted">Klaim yang sudah dicatat akan ditambahkan ke payroll pegawai pada periode terkait. Klaim baru pada periode yang payroll-nya sudah dibuat akan langsung memperbarui nominal reimbursement payroll.</div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Daftar Reimbursement — {{ \Illuminate\Support\Carbon::parse($payrollMonth)->translatedFormat('F Y') }}</div>
        <div class="table-responsive">
            <table id="reimbursementTable" class="table table-sm table-striped table-hover mb-0 align-middle w-100">
                <thead class="table-light">
                    <tr><th>No Klaim</th><th>Pegawai</th><th>Tanggal</th><th>Kategori / Keperluan</th><th>Detail</th><th class="text-end">Nominal</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($claims as $claim)
                        <tr>
                            <td>{{ $claim->claim_no }}</td>
                            <td>{{ $claim->employee?->employee_no ?: '-' }}<br>{{ $claim->employee?->name ?: 'Pegawai nonaktif' }}</td>
                            <td data-order="{{ $claim->expense_date->format('Y-m-d') }}">{{ $claim->expense_date->format('d/m/Y') }}</td>
                            <td>{{ $claim->category }}<br><small class="text-muted">{{ $claim->purpose }}</small></td>
                            <td>{{ $claim->description }}@if($claim->notes)<br><small class="text-muted">{{ $claim->notes }}</small>@endif</td>
                            <td class="text-end text-nowrap" data-order="{{ $claim->amount }}">Rp {{ number_format((float) $claim->amount, 0, ',', '.') }}</td>
                            <td>
                                @if($claim->receipt_path)
                                    <a href="{{ route('reimbursements.receipt', $claim) }}">Unduh nota</a>
                                    @if($claim->receipt_reference)<br><small class="text-muted">{{ $claim->receipt_reference }}</small>@endif
                                @else
                                    {{ $claim->receipt_reference ?: '-' }}
                                @endif
                            </td>
                            <td>
                                @if($claim->status === 'paid')
                                    <span class="badge text-bg-success">Sudah Dibayar</span>
                                @elseif($claim->status === 'rejected')
                                    <span class="badge text-bg-secondary">Dibatalkan</span>
                                @elseif($claim->status === 'pending')
                                    <span class="badge text-bg-warning">Menunggu Approval</span>
                                @elseif(in_array($claim->employee_id, $payrollEmployeeIds, true))
                                    <span class="badge text-bg-primary">Tercatat di Payroll</span>
                                @else
                                    <span class="badge text-bg-info">Siap Payroll</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if($claim->status === 'approved' && ! $claim->paid_at)
                                    <form method="POST" action="{{ route('reimbursements.cancel', $claim) }}" onsubmit="return confirm('Batalkan approval reimbursement {{ $claim->claim_no }}? Nominalnya akan dikurangi dari payroll jika sudah tercatat.')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Batalkan Approval</button>
                                    </form>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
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
                new DataTable('#reimbursementTable', {
                    responsive: true,
                    autoWidth: false,
                    pageLength: 25,
                    order: [[2, 'desc']],
                    language: {
                        emptyTable: 'Belum ada reimbursement pada periode ini.',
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
