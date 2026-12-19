@extends('layouts.app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h2 class="mb-1">Stok Opname</h2><div class="text-muted">Pilih periode, mulai opname per gudang, lalu catat jumlah fisik barang.</div></div>
</div>

<form method="GET" action="{{ route('stock-opname.index') }}" class="card border-0 shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap align-items-end gap-3">
        <div><label for="month" class="form-label">Bulan</label><select id="month" name="month" class="form-select">
            @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $monthNumber => $monthName)
                <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ $monthName }}</option>
            @endforeach
        </select></div>
        <div><label for="year" class="form-label">Tahun</label><select id="year" name="year" class="form-select">
            @foreach(range(min($year, now()->year - 5), max($year, now()->year + 1)) as $yearOption)
                <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
            @endforeach
        </select></div>
        <button class="btn btn-outline-primary">Tampilkan Periode</button>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="mb-1">Mulai Stok Opname</h5>
                <p class="text-muted small">Periode: {{ \Carbon\Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y') }}</p>
                @if($availableLocations->isNotEmpty())
                    <form method="POST" action="{{ route('stock-opname.store') }}" class="d-flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="year" value="{{ $year }}">
                        <select name="location_id" class="form-select" required aria-label="Pilih gudang">
                            <option value="">Pilih gudang</option>
                            @foreach($availableLocations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
                        </select>
                        <button class="btn btn-primary text-nowrap"><i class="bi bi-play-fill"></i> Mulai Opname</button>
                    </form>
                @else
                    <div class="alert alert-light border mb-0">Semua gudang aktif sudah memiliki opname untuk periode ini.</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-0">
                <div class="px-3 pt-3"><h5 class="mb-1">Daftar Gudang Opname</h5><p class="text-muted small">{{ \Carbon\Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y') }}</p></div>
                <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
                    <thead><tr><th class="ps-3">Gudang</th><th>No. Opname</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse($opnames as $opname)
                        <tr class="{{ $locationId === $opname->location_id ? 'table-primary' : '' }}">
                            <td class="ps-3">{{ $opname->location->name }}</td><td>{{ $opname->opname_no }}</td>
                            <td><span class="badge {{ $opname->status === 'closed' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $opname->status === 'closed' ? 'Selesai' : 'Berjalan' }}</span></td>
                            <td class="text-end pe-3"><a class="btn btn-sm btn-outline-primary" href="{{ route('stock-opname.index', ['month'=>$month,'year'=>$year,'location_id'=>$opname->location_id]) }}">Pilih Gudang</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Belum ada opname untuk periode ini.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    @if($active)
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <div><h5 class="mb-1">{{ $active->location->name }}</h5><span class="text-muted small">{{ $active->opname_no }} · {{ \Carbon\Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y') }}</span></div>
            @if($active->status !== 'closed')
                <form id="close-opname-form" method="POST" action="{{ route('stock-opname.close', $active) }}" onsubmit="return confirm('Finalisasi dan sesuaikan stok dengan jumlah aktual?')">@csrf @method('PUT')<button class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> Selesaikan Opname</button></form>
            @else
                <span class="badge text-bg-success">Opname selesai</span>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover table-bordered align-middle mb-0">
                <thead class="table-light"><tr><th style="width:55px" class="text-center">No.</th><th>Barang</th><th style="width:100px">Satuan</th><th class="text-end" style="width:145px">Stok Sistem</th><th style="width:190px">Jumlah Aktual</th><th class="text-end" style="width:145px">Selisih</th></tr></thead>
                <tbody>
                @foreach($active->items as $index => $line)
                    <tr data-item-id="{{ $line->item_id }}" data-system="{{ $line->system_quantity }}">
                        <td class="text-center text-muted">{{ $index + 1 }}</td>
                        <td>{{ $line->item?->code }} {{ $line->item?->name ?? 'Barang tidak tersedia' }}</td>
                        <td>{{ $line->item?->unit ?? '-' }}</td>
                        <td class="text-end system">{{ format_quantity($line->system_quantity) }}</td>
                        <td><div class="d-flex align-items-center gap-2"><input type="number" min="0" step="1" inputmode="numeric" class="form-control form-control-sm actual" value="{{ $line->actual_quantity !== null ? (int) $line->actual_quantity : '' }}" data-save-url="{{ route('stock-opname.actual', $active) }}" aria-label="Jumlah aktual {{ $line->item?->name }}" {{ $active->status === 'closed' ? 'disabled' : '' }}><span class="save-state small text-muted text-nowrap"></span></div></td>
                        <td class="text-end difference">-</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="card-body text-center text-muted py-5">Pilih gudang dari daftar untuk melihat dan mengisi barang pada periode ini.</div>
    @endif
</div>
@endsection

@section('scripts')
@if($active)
<script>
(() => {
    const pendingSaves = new Set();
    const inputs = [...document.querySelectorAll('.actual')];
    const updateDifference = input => {
        const row = input.closest('tr');
        const difference = row.querySelector('.difference');
        if (input.value === '') { difference.textContent = '-'; return; }
        const result = Number(input.value) - Number(row.dataset.system);
        difference.textContent = result.toLocaleString('id-ID', { maximumFractionDigits: 3 });
        difference.classList.toggle('text-danger', result < 0);
        difference.classList.toggle('text-success', result > 0);
    };
    const save = input => {
        if (input.disabled || input.value === '') return Promise.resolve();
        const row = input.closest('tr');
        const state = row.querySelector('.save-state');
        updateDifference(input);
        state.textContent = 'Menyimpan…';
        const request = fetch(input.dataset.saveUrl, {
            method: 'POST',
            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
            body: JSON.stringify({item_id: row.dataset.itemId, actual_quantity: input.value})
        }).then(response => {
            if (!response.ok) throw new Error('save failed');
            state.textContent = 'Tersimpan';
            state.classList.remove('text-danger');
            state.classList.add('text-success');
        }).catch(() => {
            state.textContent = 'Gagal';
            state.classList.remove('text-success');
            state.classList.add('text-danger');
        }).finally(() => pendingSaves.delete(request));
        pendingSaves.add(request);
        return request;
    };
    inputs.forEach((input, index) => {
        updateDifference(input);
        input.addEventListener('input', () => updateDifference(input));
        input.addEventListener('blur', () => { save(input); });
        input.addEventListener('keydown', event => {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            if (inputs[index + 1]) inputs[index + 1].focus();
            else save(input);
        });
    });
    document.getElementById('close-opname-form')?.addEventListener('submit', async event => {
        const form = event.currentTarget;
        event.preventDefault();
        await Promise.all([...inputs.map(save), ...pendingSaves]);
        if (document.querySelector('.save-state.text-danger')) {
            alert('Ada jumlah aktual yang gagal disimpan. Periksa koneksi lalu coba lagi.');
            return;
        }
        form.submit();
    });
})();
</script>
@endif
@endsection
