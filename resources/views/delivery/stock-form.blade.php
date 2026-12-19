@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2>Buat Konsinyasi</h2><div class="text-muted">Gudang asal: {{ $source->name }}</div></div>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.stock', ['location_id' => $source->id]) }}">Kembali ke Stok</a>
</div>
<form method="POST" action="{{ route('delivery.stock.store') }}" class="card card-outline card-primary">
    @csrf
    <input type="hidden" name="source_location_id" value="{{ $source->id }}">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Tanggal Kirim *</label><input type="date" name="delivery_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Lokasi Asal</label><input class="form-control" value="{{ $source->name }}" readonly></div>
            <div class="col-md-3"><label class="form-label">Rumah Sakit / Klinik Tujuan *</label><select name="customer_id" id="deliveryCustomer" class="form-select" required><option value="">Pilih customer tujuan</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" data-location="{{ $customer->location->name }}" data-address="{{ $customer->address }}" data-pic="{{ $customer->pic }}">{{ $customer->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Lokasi Tujuan</label><input id="destinationLocation" class="form-control" value="" readonly placeholder="Mengikuti lokasi customer"></div>
            <div class="col-md-3"><label class="form-label">Penerima *</label><input name="recipient_name" id="recipientName" class="form-control" required maxlength="150"></div>
            <div class="col-12"><label class="form-label">Alamat Pengiriman</label><input name="shipping_address" id="shippingAddress" class="form-control"></div>
        </div>
        <div class="table-responsive mt-4">
            <table class="table table-sm table-bordered align-middle">
                <thead><tr><th>Barang</th><th>Satuan</th><th class="text-end">Stok Tersedia</th><th style="width:200px">Jumlah Kirim *</th></tr></thead>
                <tbody>
                @foreach($items as $item)
                    @php($available = (float) $stocks[$item->id])
                    <tr>
                        <td>{{ $item->code }} - {{ $item->name }}</td>
                        <td>{{ $item->unit }}</td>
                        <td class="text-end">{{ format_quantity($available) }}</td>
                        <td><input type="hidden" name="items[{{ $loop->index }}][item_id]" value="{{ $item->id }}"><input type="number" name="items[{{ $loop->index }}][quantity]" class="form-control form-control-sm" min=".001" max="{{ $available }}" step=".001" value="{{ format_quantity_input(min(1, $available)) }}" required></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
    </div>
    <div class="card-footer"><button class="btn btn-success"><i class="bi bi-truck"></i> Simpan Pengiriman</button></div>
</form>
@endsection
@push('scripts')
<script>
document.getElementById('deliveryCustomer').addEventListener('change', function () {
    const option = this.selectedOptions[0];
    document.getElementById('destinationLocation').value = option.dataset.location || '';
    document.getElementById('shippingAddress').value = option.dataset.address || '';
    document.getElementById('recipientName').value = option.dataset.pic || '';
});
</script>
@endpush
