@extends('layouts.app')

@section('content')
<div class="mb-3">
    <h2>Edit Surat Jalan</h2>
    <div class="text-muted">{{ $order->delivery_no }} · {{ $order->customer->name }}</div>
</div>

<form method="POST" action="{{ route('delivery.update', $order) }}" class="card border-0 shadow-sm">
    @csrf
    @method('PUT')
    <div class="card-body">
        @if($order->invoice)
            <div class="alert alert-info">
                Barang dan jumlah mengikuti invoice {{ $order->invoice->invoice_no }} dan tidak dapat diubah dari surat jalan.
            </div>
        @endif
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label for="delivery_date" class="form-label">Tanggal</label>
                <input id="delivery_date" type="date" name="delivery_date" value="{{ old('delivery_date', $order->delivery_date->format('Y-m-d')) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label for="recipient_name" class="form-label">Penerima</label>
                <input id="recipient_name" name="recipient_name" value="{{ old('recipient_name', $order->recipient_name) }}" class="form-control" maxlength="150">
            </div>
            <div class="col-md-4">
                <label for="shipping_address" class="form-label">Alamat Pengiriman</label>
                <input id="shipping_address" name="shipping_address" value="{{ old('shipping_address', $order->shipping_address) }}" class="form-control" maxlength="2000">
            </div>
        </div>
        <div class="mb-3">
            <label for="notes" class="form-label">Catatan</label>
            <textarea id="notes" name="notes" rows="3" class="form-control" maxlength="2000">{{ old('notes', $order->notes) }}</textarea>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('delivery.show', $order) }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </div>
</form>
@endsection
