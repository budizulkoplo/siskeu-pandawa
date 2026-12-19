@extends('layouts.app')

@section('content')
<div class="mb-3">
    <h2>Edit Konsinyasi</h2>
    <div class="text-muted">{{ $order->delivery_no }} · {{ $order->customer->name }}</div>
</div>
<form method="POST" action="{{ route('delivery.update', $order) }}" class="card border-0 shadow-sm">
    @csrf
    @method('PUT')
    <div class="card-body">
        @if($errors->any())<div class="alert alert-danger">Periksa kembali tanggal dan daftar barang.</div>@endif
        <div class="row g-3 mb-4">
            <div class="col-md-4"><label class="form-label">Tanggal</label><input type="date" name="delivery_date" value="{{ old('delivery_date', $order->delivery_date->format('Y-m-d')) }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Penerima</label><input name="recipient_name" value="{{ old('recipient_name', $order->recipient_name) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Alamat</label><input name="shipping_address" value="{{ old('shipping_address', $order->shipping_address) }}" class="form-control"></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-2"><h5 class="mb-0">Barang konsinyasi</h5><button class="btn btn-sm btn-outline-primary" type="button" id="add-line">Tambah barang</button></div>
        <div class="table-responsive"><table class="table table-bordered align-middle"><thead><tr><th style="min-width:260px">Barang</th><th style="width:130px">Jumlah</th><th style="width:160px">Batch</th><th>Catatan</th><th style="width:70px"></th></tr></thead><tbody id="lines">
            @foreach(old('items', $order->items->map(fn($line) => ['item_id' => $line->item_id, 'quantity' => $line->quantity, 'batch' => $line->batch, 'notes' => $line->notes])->all()) as $i => $line)
                <tr><td><select name="items[{{ $i }}][item_id]" class="form-select" required><option value="">Pilih barang</option>@foreach($items as $item)<option value="{{ $item->id }}" @selected((string)($line['item_id'] ?? '') === (string)$item->id)>{{ $item->name }} ({{ $item->unit }})</option>@endforeach</select></td><td><input type="number" name="items[{{ $i }}][quantity]" value="{{ $line['quantity'] }}" min="0.001" step="0.001" class="form-control" required></td><td><input name="items[{{ $i }}][batch]" value="{{ $line['batch'] ?? '' }}" class="form-control"></td><td><input name="items[{{ $i }}][notes]" value="{{ $line['notes'] ?? '' }}" class="form-control"></td><td><button type="button" class="btn btn-sm btn-outline-danger remove-line">Hapus</button></td></tr>
            @endforeach
        </tbody></table></div>
        <div class="mb-3"><label class="form-label">Catatan transaksi</label><textarea name="notes" rows="3" class="form-control">{{ old('notes', $order->notes) }}</textarea></div>
        <div class="d-flex gap-2"><button class="btn btn-primary">Simpan Perubahan</button><a href="{{ route('delivery.show', $order) }}" class="btn btn-outline-secondary">Kembali</a></div>
    </div>
</form>
<template id="line-template"><tr><td><select name="items[__INDEX__][item_id]" class="form-select" required><option value="">Pilih barang</option>@foreach($items as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit }})</option>@endforeach</select></td><td><input type="number" name="items[__INDEX__][quantity]" min="0.001" step="0.001" class="form-control" required></td><td><input name="items[__INDEX__][batch]" class="form-control"></td><td><input name="items[__INDEX__][notes]" class="form-control"></td><td><button type="button" class="btn btn-sm btn-outline-danger remove-line">Hapus</button></td></tr></template>
<script>
(() => {
    const lines = document.getElementById('lines');
    let index = lines.querySelectorAll('tr').length;
    document.getElementById('add-line').addEventListener('click', () => {
        lines.insertAdjacentHTML('beforeend', document.getElementById('line-template').innerHTML.replaceAll('__INDEX__', index++));
    });
    lines.addEventListener('click', event => {
        if (event.target.closest('.remove-line') && lines.querySelectorAll('tr').length > 1) event.target.closest('tr').remove();
    });
})();
</script>
@endsection
