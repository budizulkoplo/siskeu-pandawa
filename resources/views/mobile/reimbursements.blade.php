@extends('mobile.layout')

@section('title', 'Reimbursement | Pandawa Mobile')

@section('content')
    <header class="mobile-heading"><h1>Reimbursement</h1><p>Ajukan penggantian biaya pribadi dan pantau proses peninjauannya.</p></header>
    <section class="mobile-card">
        <h2>Ajukan klaim</h2>
        <form method="POST" action="{{ route('mobile.reimbursements.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="mobile-meta">
                <div class="mobile-form-group"><label for="expenseDate">Tanggal pengeluaran</label><input id="expenseDate" class="mobile-input" type="date" name="expense_date" value="{{ old('expense_date', today()->toDateString()) }}" required></div>
                <div class="mobile-form-group"><label for="payrollMonth">Periode payroll</label><input id="payrollMonth" class="mobile-input" type="month" name="payroll_month" value="{{ old('payroll_month', now()->format('Y-m')) }}" required></div>
            </div>
            <div class="mobile-form-group"><label for="category">Kategori</label><select id="category" class="mobile-input" name="category" required><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>@endforeach</select></div>
            <div class="mobile-form-group"><label for="purpose">Keperluan</label><input id="purpose" class="mobile-input" type="text" name="purpose" maxlength="255" value="{{ old('purpose') }}" required></div>
            <div class="mobile-form-group"><label for="description">Rincian pengeluaran</label><textarea id="description" class="mobile-input" name="description" maxlength="3000" required>{{ old('description') }}</textarea></div>
            <div class="mobile-form-group"><label for="amount">Jumlah (Rp)</label><input id="amount" class="mobile-input" type="number" name="amount" min="0.01" step="0.01" value="{{ old('amount') }}" required></div>
            <div class="mobile-form-group"><label for="receipt">Foto atau file nota *</label><input id="receipt" class="mobile-input" type="file" name="receipt" accept="image/jpeg,image/png,application/pdf" capture="environment" required><small class="mobile-help">Wajib diisi. Format JPG, PNG, atau PDF; maksimal 5 MB.</small></div>
            <div class="mobile-form-group"><label for="receiptReference">Referensi bukti (opsional)</label><input id="receiptReference" class="mobile-input" type="text" name="receipt_reference" maxlength="120" value="{{ old('receipt_reference') }}"></div>
            <div class="mobile-form-group"><label for="notes">Catatan (opsional)</label><textarea id="notes" class="mobile-input" name="notes" maxlength="2000">{{ old('notes') }}</textarea></div>
            <button class="mobile-button block" type="submit">Kirim klaim</button>
        </form>
    </section>
    <section class="mobile-card">
        <h2>Riwayat klaim</h2>
        @forelse($claims as $claim)
            <div class="mobile-row">
                <div class="mobile-row-copy"><strong>{{ $claim->claim_no ?: 'Klaim #'.$claim->id }} · {{ $claim->category }}</strong><small>{{ $claim->expense_date->format('d/m/Y') }} · Rp {{ number_format((float) $claim->amount, 0, ',', '.') }}</small><small>{{ $claim->purpose }}</small>@if($claim->receipt_path)<small><a href="{{ route('mobile.reimbursements.receipt', $claim) }}">Unduh nota</a></small>@endif</div>
                <span class="mobile-pill {{ $claim->status === 'pending' ? 'pending' : ($claim->status === 'rejected' ? 'rejected' : 'approved') }}">{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'paid' => 'Dibayar'][$claim->status] ?? ucfirst($claim->status) }}</span>
            </div>
        @empty
            <div class="mobile-empty">Belum ada klaim reimbursement.</div>
        @endforelse
        @if($claims->hasPages())<div class="mobile-pagination">{{ $claims->links() }}</div>@endif
    </section>
@endsection
