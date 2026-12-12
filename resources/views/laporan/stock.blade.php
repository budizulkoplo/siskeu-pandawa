@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2>Stok Gudang</h2><div class="text-muted">Pilih lokasi untuk melihat dan mengirim stok barang.</div></div>
</div>
<form method="GET" action="{{ route('reports.stock') }}" class="card card-body mb-3">
    <div class="row align-items-end g-2">
        <div class="col-md-5">
            <label for="locationFilter" class="form-label">Lokasi Gudang</label>
            <select id="locationFilter" name="location_id" class="form-select" required>
                <option value="">Pilih lokasi gudang</option>
                @foreach($locations as $location)
                    <option value="{{ $location->id }}" @selected((string) $locationId === (string) $location->id)>{{ $location->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-primary">Tampilkan Stok</button></div>
    </div>
</form>

@if($locationId)
    <form method="GET" action="{{ route('delivery.stock.create') }}" id="stockDeliveryForm">
        <input type="hidden" name="source_location_id" value="{{ $locationId }}">
        <div class="card card-outline card-primary">
            <div class="card-header">
              <div class="d-flex w-100 justify-content-between align-items-center">
                <strong>{{ $locations->firstWhere('id', $locationId)?->name }}</strong>
                <button class="btn btn-sm btn-success ms-auto" id="sendSelected" type="submit" disabled><i class="bi bi-truck"></i> Kirim Barang Terpilih <span class="badge text-bg-light" id="selectedCount">0</span></button>
              </div>
            </div>
            @unless($hasAvailableStock)
                <div class="alert alert-warning mx-3 mt-3 mb-0"><i class="bi bi-exclamation-triangle"></i> Belum ada stok tersedia di gudang ini. Barang tidak dapat dikirim sebelum stok masuk.</div>
            @endunless
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover mb-0 align-middle">
                    <thead><tr><th>Pilih</th><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th class="text-end">Stok</th><th>Satuan</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($items as $item)
                        @php($quantity = (float) ($stocks[$item->id] ?? 0))
                        @php($stockClass = $quantity <= 5 ? 'table-danger' : ($quantity < 10 ? 'table-warning' : ''))
                        <tr class="{{ $stockClass }}">
                            <td><input class="form-check-input" type="checkbox" name="items[]" value="{{ $item->id }}" aria-label="Pilih {{ $item->name }}" @disabled($quantity <= 0)></td>
                            <td>{{ $item->code }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->category?->name ?: '-' }}</td>
                            <td class="text-end fw-semibold">{{ number_format($quantity, 3, ',', '.') }}</td>
                            <td>{{ $item->unit }}</td>
                            <td>
                                @if($quantity <= 5)
                                    <span class="badge text-bg-danger">Stok kritis</span>
                                @elseif($quantity < 10)
                                    <span class="badge text-bg-warning">Stok menipis</span>
                                @else
                                    <span class="badge text-bg-light">Cukup</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data barang.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-muted">
                <span class="badge text-bg-danger">Merah</span> stok 5 atau kurang
                <span class="badge text-bg-warning ms-2">Kuning</span> stok 6-9
                <span class="badge text-bg-light ms-2">Polos</span> stok 10 atau lebih
            </div>
        </div>
    </form>
@else
    <div class="alert alert-info">Belum ada lokasi gudang aktif untuk menampilkan stok.</div>
@endif
@endsection
@push('scripts')
<script>
const stockDeliveryForm=document.getElementById('stockDeliveryForm');
if(stockDeliveryForm){
 const checkboxes=[...stockDeliveryForm.querySelectorAll('input[name="items[]"]')];
 const button=document.getElementById('sendSelected');
 const count=document.getElementById('selectedCount');
 const updateSelection=()=>{const selected=checkboxes.filter(input=>input.checked).length;count.textContent=selected;button.disabled=selected===0};
 checkboxes.forEach(input=>input.addEventListener('change',updateSelection));
 updateSelection();
}
</script>
@endpush
