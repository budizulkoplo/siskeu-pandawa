@extends('layouts.app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h2 class="mb-1">Invoice / Faktur</h2>
        <div class="text-muted">Kelola tagihan customer dan histori pembayaran.</div>
    </div>
    <a class="btn btn-primary" href="{{ route('invoices.create') }}">
        <i class="bi bi-plus-lg"></i> Invoice Baru
    </a>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['Belum Dibayar', $metrics['unpaid'], 'warning'],
        ['Overdue', $metrics['overdue'], 'danger'],
        ['Jatuh Tempo 7 Hari', $metrics['due_soon'], 'info'],
        ['Lunas Bulan Ini', $metrics['paid_month'], 'success'],
    ] as $metric)
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">{{ $metric[0] }}</div>
                    <div class="fs-5 fw-bold text-{{ $metric[2] }}">Rp {{ number_format($metric[1], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<form method="GET" action="{{ route('invoices.index') }}" class="d-flex flex-wrap align-items-end gap-2 mb-3">
    <div style="width: min(100%, 260px)">
        <label for="invoiceStatus" class="form-label mb-1">Filter status</label>
        <select name="status" id="invoiceStatus" class="form-select">
            <option value="">Semua Status</option>
            @foreach(['draft' => 'Draft', 'sent' => 'Terkirim', 'unpaid' => 'Belum Dibayar', 'partially_paid' => 'Sebagian Dibayar', 'paid' => 'Lunas', 'cancelled' => 'Cancelled'] as $key => $name)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-outline-primary" type="submit">Filter</button>
    @if(request()->filled('status'))
        <a href="{{ route('invoices.index') }}" class="btn btn-link text-decoration-none">Reset</a>
    @endif
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="min-width: 1050px">
            <thead class="table-light">
                <tr>
                    <th>Nomor Invoice</th>
                    <th>Customer</th>
                    <th>Pasien</th>
                    <th>Penjamin</th>
                    <th>Tanggal</th>
                    <th>Jatuh Tempo</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td class="fw-semibold">{{ $invoice->invoice_no }}</td>
                        <td>{{ $invoice->customer->name }}</td>
                        <td>{{ $invoice->patient_name ?: '-' }}</td>
                        <td>
                            <span class="badge text-bg-{{ $invoice->is_bpjs ? 'info' : 'secondary' }}">
                                {{ $invoice->is_bpjs ? 'BPJS' : 'Non-BPJS' }}
                            </span>
                        </td>
                        <td>{{ $invoice->invoice_date->format('d/m/Y') }}</td>
                        <td>{{ optional($invoice->due_date)->format('d/m/Y') ?: '-' }}</td>
                        <td class="text-end text-nowrap">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge text-bg-{{ $invoice->display_status === 'Lunas' ? 'success' : ($invoice->display_status === 'Overdue' ? 'danger' : 'warning') }}">
                                {{ $invoice->display_status }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                @unless($invoice->payments->contains(fn ($payment) => $payment->cash_transaction_id))
                                    <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-sm btn-warning">Edit</a>
                                @endunless
                                @if($invoice->payment_method === 'tempo' && $invoice->display_status !== 'Lunas')
                                    <a href="{{ route('invoices.show', $invoice) }}#payment" class="btn btn-sm btn-success">Pembayaran</a>
                                @endif
                                <a href="{{ route('invoices.print', $invoice) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="Cetak ulang invoice" aria-label="Cetak ulang invoice">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">Belum ada invoice.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body py-3">
        {{ $invoices->withQueryString()->links() }}
    </div>
</div>
@endsection
