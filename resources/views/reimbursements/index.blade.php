@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-1">Reimbursement Pegawai</h2>
        <div class="text-muted">Catat klaim dan pantau jumlah yang disetujui untuk dibayarkan saat penggajian.</div>
    </div>
</div>

<form method="GET" action="{{ route('reimbursements.index') }}" class="card card-body mb-3">
    <div class="row align-items-end g-2">
        <div class="col-md-3">
            <label for="payrollMonth" class="form-label">Bulan Penggajian</label>
            <input id="payrollMonth" type="month" name="month" class="form-control" value="{{ $month }}">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary">Tampilkan</button></div>
    </div>
</form>

<div class="card card-outline card-primary mb-3">
    <div class="card-header"><strong>Input Klaim Reimbursement</strong></div>
    <form method="POST" action="{{ route('reimbursements.store') }}">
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
                    <label class="form-label" for="claimPayrollMonth">Bulan Penggajian *</label>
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
                    <label class="form-label" for="claimNotes">Catatan</label>
                    <input id="claimNotes" name="notes" class="form-control" maxlength="2000" value="{{ old('notes') }}">
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button class="btn btn-primary" @disabled($employees->isEmpty())><i class="bi bi-save"></i> Simpan Klaim</button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-header"><strong>Ringkasan Penggajian {{ \Illuminate\Support\Carbon::parse($payrollMonth)->translatedFormat('F Y') }}</strong></div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead>
                <tr><th>Pegawai</th><th class="text-end">Menunggu Persetujuan</th><th class="text-end">Disetujui / Akan Dibayar</th><th class="text-end">Sudah Dibayar</th></tr>
            </thead>
            <tbody>
                @forelse($summary as $row)
                    <tr>
                        <td>{{ $row['employee']?->name ?: 'Pegawai nonaktif' }}</td>
                        <td class="text-end">Rp {{ number_format((float) $row['pending'], 2, ',', '.') }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format((float) $row['approved'], 2, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format((float) $row['paid'], 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada klaim untuk bulan penggajian ini.</td></tr>
                @endforelse
            </tbody>
            @if($summary->isNotEmpty())
                <tfoot class="table-light">
                    <tr>
                        <th>Total</th>
                        <th class="text-end">Rp {{ number_format((float) $summary->sum('pending'), 2, ',', '.') }}</th>
                        <th class="text-end">Rp {{ number_format((float) $summary->sum('approved'), 2, ',', '.') }}</th>
                        <th class="text-end">Rp {{ number_format((float) $summary->sum('paid'), 2, ',', '.') }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
    <div class="card-footer small text-muted">Nominal pada kolom “Disetujui / Akan Dibayar” merupakan klaim yang dapat dimasukkan ke penggajian. Pencatatan ini belum mengubah saldo rekening atau kas.</div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header"><strong>Daftar Klaim — {{ \Illuminate\Support\Carbon::parse($payrollMonth)->translatedFormat('F Y') }}</strong></div>
    <div class="table-responsive">
        <table class="table table-sm table-striped table-hover mb-0 align-middle">
            <thead>
                <tr><th>No Klaim</th><th>Pegawai</th><th>Tanggal</th><th>Kategori / Keperluan</th><th>Detail</th><th class="text-end">Nominal</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($claims as $claim)
                    <tr>
                        <td>{{ $claim->claim_no }}</td>
                        <td>{{ $claim->employee?->name ?: 'Pegawai nonaktif' }}</td>
                        <td>{{ $claim->expense_date->format('d/m/Y') }}</td>
                        <td>{{ $claim->category }}<br><small class="text-muted">{{ $claim->purpose }}</small></td>
                        <td>{{ $claim->description }}@if($claim->notes)<br><small class="text-muted">{{ $claim->notes }}</small>@endif</td>
                        <td class="text-end">Rp {{ number_format((float) $claim->amount, 2, ',', '.') }}</td>
                        <td>{{ $claim->receipt_reference ?: '-' }}</td>
                        <td>
                            @php($statusLabel = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'paid' => 'Dibayar', 'rejected' => 'Ditolak'][$claim->status] ?? ucfirst($claim->status))
                            @php($statusClass = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-primary', 'paid' => 'text-bg-success', 'rejected' => 'text-bg-danger'][$claim->status] ?? 'text-bg-secondary')
                            <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="text-nowrap">
                            @if($claim->status === 'pending')
                                <form method="POST" action="{{ route('reimbursements.status', $claim) }}" class="d-inline">
                                    @csrf @method('PATCH')<input type="hidden" name="status" value="approved">
                                    <button class="btn btn-sm btn-outline-primary" title="Setujui klaim">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('reimbursements.status', $claim) }}" class="d-inline" onsubmit="return confirm('Tolak klaim {{ $claim->claim_no }}?')">
                                    @csrf @method('PATCH')<input type="hidden" name="status" value="rejected">
                                    <button class="btn btn-sm btn-outline-danger" title="Tolak klaim">Tolak</button>
                                </form>
                            @elseif($claim->status === 'approved')
                                <form method="POST" action="{{ route('reimbursements.status', $claim) }}" class="d-inline" onsubmit="return confirm('Tandai klaim ini sudah dibayarkan melalui penggajian?')">
                                    @csrf @method('PATCH')<input type="hidden" name="status" value="paid">
                                    <button class="btn btn-sm btn-outline-success">Tandai Dibayar</button>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada klaim untuk bulan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
