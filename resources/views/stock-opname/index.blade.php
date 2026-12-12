@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Stok Opname Bulanan</h3>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#opnameModal"><i class="bi bi-plus-circle"></i> Buat Opname</button>
</div>
<div class="card card-outline card-primary">
    <div class="card-body">
        @if($active)
            <div class="d-flex justify-content-between mb-3">
                <div><strong>{{ $active->opname_no }}</strong><br><span class="text-muted">{{ $active->location->name }} - {{ $active->opname_date->format('d/m/Y') }}</span></div>
                @if($active->status !== 'closed')
                    <form method="POST" action="{{ route('stock-opname.close', $active) }}" onsubmit="return confirm('Finalisasi dan sesuaikan stok?')">@csrf @method('PUT')<button class="btn btn-success btn-sm">Closing Stok Opname</button></form>
                @else
                    <span class="badge bg-success">Closed</span>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>Barang</th><th>Satuan</th><th class="text-end">Stok Sistem</th><th style="width:180px">Stok Aktual</th><th class="text-end">Selisih</th></tr></thead>
                    <tbody>
                    @foreach($active->items as $line)
                        <tr data-item-id="{{ $line->item_id }}">
                            <td>{{ $line->item->code }} - {{ $line->item->name }}</td>
                            <td>{{ $line->item->unit }}</td>
                            <td class="text-end system">{{ format_quantity($line->system_quantity) }}</td>
                            <td><input type="number" min="0" step=".001" class="form-control form-control-sm actual" value="{{ $line->actual_quantity !== null ? format_quantity_input($line->actual_quantity) : '' }}" data-opname="{{ $active->id }}" {{ $active->status === 'closed' ? 'disabled' : '' }}></td>
                            <td class="text-end difference">-</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center text-muted py-4">Pilih gudang atau buat stok opname baru.</div>
        @endif
    </div>
</div>
<div class="modal fade" id="opnameModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('stock-opname.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Buat Stok Opname</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="mb-3"><label>Lokasi / Gudang</label><select name="location_id" class="form-select" required><option value="">Pilih lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></div><div><label>Tanggal Opname</label><input type="date" name="opname_date" value="{{ now()->toDateString() }}" class="form-control" required></div></div>
    <div class="modal-footer"><button class="btn btn-primary">Buat</button></div>
</form></div></div>
@endsection
@section('scripts')
<script>
const updateDiff=row=>{const system=parseFloat(row.querySelector('.system').textContent.replace('.','').replace(',','.'))||0;const actual=parseFloat(row.querySelector('.actual').value||0);row.querySelector('.difference').textContent=(actual-system).toLocaleString('id-ID',{maximumFractionDigits:3})};
document.querySelectorAll('.actual').forEach(input=>{const row=input.closest('tr');updateDiff(row);input.addEventListener('change',async()=>{updateDiff(row);const items={};items[row.dataset.itemId]={actual_quantity:input.value};const res=await fetch(`{{ url('/stok-opname') }}/{{ $active?->id }}/actual`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({items})});if(!res.ok)alert('Stok aktual gagal disimpan.')}})});
</script>
@endsection
