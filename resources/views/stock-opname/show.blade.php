@extends('layouts.app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="{{ route('stock-opname.index', ['month'=>$stockOpname->opname_date->month, 'year'=>$stockOpname->opname_date->year]) }}" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left"></i> Kembali ke daftar opname</a>
        <h2 class="mb-1">Stok Opname · {{ $stockOpname->location->name }}</h2>
        <div class="text-muted">Periode {{ $stockOpname->opname_date->locale('id')->translatedFormat('F Y') }}</div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('stock-opname.export', $stockOpname) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
        <span class="badge {{ $stockOpname->status === 'closed' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $stockOpname->status === 'closed' ? 'Selesai' : 'Berjalan' }}</span>
        @if($stockOpname->status !== 'closed')
            <form id="close-opname-form" method="POST" action="{{ route('stock-opname.close', $stockOpname) }}" onsubmit="return confirm('Finalisasi dan sesuaikan stok dengan jumlah aktual?')">@csrf @method('PUT')<button class="btn btn-success"><i class="bi bi-check2-circle"></i> Selesaikan Opname</button></form>
        @endif
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <strong>{{ number_format($stockOpname->items->count(), 0, ',', '.') }} barang</strong>
            <span class="text-muted ms-2">Jumlah aktual disimpan otomatis saat diketik.</span>
        </div>
        @if($stockOpname->status !== 'closed')
            <form method="POST" action="{{ route('stock-opname.items.store', $stockOpname) }}" id="manual-item-form" class="d-flex flex-wrap align-items-start gap-2">
                @csrf
                <input type="hidden" name="item_id" id="manual-item-id">
                <div class="position-relative" style="width:min(100%, 360px)">
                    <label class="visually-hidden" for="manual-item-search">Cari barang untuk ditambahkan</label>
                    <input type="search" id="manual-item-search" class="form-control form-control-sm" placeholder="Cari kode atau nama barang..." autocomplete="off" data-search-url="{{ route('stock-opname.items.search', $stockOpname) }}">
                    <div id="manual-item-results" class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none" style="max-height:260px;overflow-y:auto;z-index:1050" role="listbox"></div>
                    <div id="manual-item-selection" class="form-text">Ketik minimal 2 karakter untuk mencari.</div>
                </div>
                <button type="submit" id="manual-item-submit" class="btn btn-sm btn-outline-primary" disabled>
                    <i class="bi bi-plus-lg"></i> Tambah Barang
                </button>
            </form>
        @endif
    </div>
    <div class="table-responsive">
        <table id="stockOpnameTable" class="table table-sm table-hover table-bordered align-middle mb-0">
            <thead class="table-light"><tr><th style="width:55px" class="text-center">No.</th><th>Barang</th><th style="width:90px">Satuan</th><th class="text-end" style="width:125px">Stok Awal Konsi</th><th class="text-end" style="width:115px">Pemakaian</th><th class="text-end" style="width:115px">Stok Sistem</th><th class="text-end" style="width:155px">Nilai Stok Sistem</th><th style="width:155px">Actual Stok</th><th class="text-end" style="width:110px">Selisih</th><th class="text-end" style="width:155px">Nilai Selisih</th></tr></thead>
            <tbody>
            @forelse($stockOpname->items as $index => $line)
                    <tr data-item-id="{{ $line->item_id }}" data-system="{{ $line->system_quantity }}" data-price="{{ $line->item?->purchase_price ?? 0 }}">
                        <td class="text-center text-muted">{{ $index + 1 }}</td>
                        <td>{{ $line->item?->code }} {{ $line->item?->name ?? 'Barang tidak tersedia' }} @if($line->is_manual)<span class="badge text-bg-info ms-1">Manual</span>@endif</td>
                        <td>{{ $line->item?->unit ?? '-' }}</td>
                        <td class="text-end">{{ format_quantity($line->opening_quantity) }}</td>
                        <td class="text-end">{{ format_quantity($line->usage_quantity) }}</td>
                        <td class="text-end">{{ format_quantity($line->system_quantity) }}</td>
                        <td class="text-end">{{ format_rupiah((float) $line->system_quantity * (float) ($line->item?->purchase_price ?? 0)) }}</td>
                        <td><input type="number" min="0" step="1" inputmode="numeric" class="form-control actual" value="{{ $line->actual_quantity !== null ? (int) $line->actual_quantity : '' }}" data-save-url="{{ route('stock-opname.actual', $stockOpname) }}" aria-label="Actual stok {{ $line->item?->name }}" {{ $stockOpname->status === 'closed' ? 'disabled' : '' }}></td>
                        <td class="text-end difference">-</td>
                        <td class="text-end difference-value">-</td>
                    </tr>
            @empty
                <tr><td colspan="10" class="text-center text-muted py-4">Belum ada barang dengan riwayat stok di gudang ini. Cari dan tambahkan barang secara manual jika diperlukan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div id="opname-toasts" class="opname-toasts" aria-live="polite" aria-atomic="true"></div>
@endsection

@push('styles')
<style>
    .opname-toasts{position:fixed;right:24px;bottom:24px;z-index:1090;display:flex;flex-direction:column-reverse;gap:8px;pointer-events:none}
    .opname-toast{min-width:280px;max-width:min(420px,calc(100vw - 32px));padding:12px 16px;border-radius:6px;color:#fff;box-shadow:0 4px 16px #0003;opacity:0;transform:translateY(8px);transition:all .18s ease}
    .opname-toast.show{opacity:1;transform:translateY(0)}
    .opname-toast.success{background:#198754}.opname-toast.error{background:#dc3545}
</style>
@endpush

@push('scripts')
<script>
(() => {
    new DataTable('#stockOpnameTable', {
        responsive: true,
        autoWidth: false,
        paging: false,
        lengthChange: false,
        language: {
            emptyTable: 'Belum ada data opname.',
            search: 'Cari:',
            zeroRecords: 'Data tidak ditemukan'
        }
    });

    const inputs = [...document.querySelectorAll('.actual')];
    const states = new WeakMap();
    const pending = new Set();
    const toastContainer = document.getElementById('opname-toasts');
    const manualItemForm = document.getElementById('manual-item-form');
    const itemSearch = document.getElementById('manual-item-search');
    if (manualItemForm && itemSearch) {
        const itemId = document.getElementById('manual-item-id');
        const itemResults = document.getElementById('manual-item-results');
        const itemSelection = document.getElementById('manual-item-selection');
        const itemSubmit = document.getElementById('manual-item-submit');
        let searchTimer;
        let searchController;

        itemSearch.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchController?.abort();
            itemId.value = '';
            itemSubmit.disabled = true;
            itemSelection.textContent = '';
            const term = itemSearch.value.trim();
            itemResults.replaceChildren();
            itemResults.classList.add('d-none');
            if (term.length < 2) {
                itemSelection.textContent = 'Ketik minimal 2 karakter untuk mencari.';
                return;
            }

            searchTimer = setTimeout(async () => {
                searchController = new AbortController();
                try {
                    const response = await fetch(`${itemSearch.dataset.searchUrl}?q=${encodeURIComponent(term)}`, {
                        headers: {Accept: 'application/json'},
                        signal: searchController.signal
                    });
                    if (!response.ok) throw new Error('search failed');
                    const data = await response.json();
                    if (itemSearch.value.trim() !== term) return;
                    if (data.items.length === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'list-group-item text-muted';
                        empty.textContent = 'Barang tidak ditemukan.';
                        itemResults.appendChild(empty);
                    } else {
                        data.items.forEach(item => {
                            const option = document.createElement('button');
                            option.type = 'button';
                            option.className = 'list-group-item list-group-item-action';
                            option.textContent = `${item.code} - ${item.name} (${item.unit})`;
                            option.addEventListener('click', () => {
                                itemId.value = item.id;
                                itemSearch.value = option.textContent;
                                itemSelection.textContent = 'Barang dipilih. Klik Tambah Barang untuk memasukkannya ke opname.';
                                itemSubmit.disabled = false;
                                itemResults.classList.add('d-none');
                            });
                            itemResults.appendChild(option);
                        });
                    }
                    itemResults.classList.remove('d-none');
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    itemSelection.textContent = 'Pencarian gagal. Silakan coba lagi.';
                }
            }, 250);
        });

        manualItemForm.addEventListener('submit', event => {
            if (!itemId.value) {
                event.preventDefault();
                itemSelection.textContent = 'Pilih barang dari hasil pencarian terlebih dahulu.';
                return;
            }
            itemSubmit.disabled = true;
            itemSubmit.textContent = 'Menambahkan...';
        });

        document.addEventListener('click', event => {
            if (!manualItemForm.contains(event.target)) itemResults.classList.add('d-none');
        });
    }

    const toastr = {
        options: {positionClass: 'toast-bottom-right'},
        show(type, message) {
            const toast = document.createElement('div');
            toast.className = `opname-toast ${type}`;
            toast.textContent = message;
            toastContainer.appendChild(toast);
            requestAnimationFrame(() => toast.classList.add('show'));
            setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 220); }, 2800);
        },
        success(message) { this.show('success', message); },
        error(message) { this.show('error', message); }
    };
    const numberText = value => Number(value).toLocaleString('id-ID', {maximumFractionDigits: 3});
    const rupiahText = value => `Rp ${Math.round(value).toLocaleString('id-ID')}`;
    const updateDifference = input => {
        const row = input.closest('tr');
        const cell = row.querySelector('.difference');
        const valueCell = row.querySelector('.difference-value');
        if (input.value === '') {
            cell.textContent = '-';
            valueCell.textContent = '-';
            cell.classList.remove('text-danger','text-success');
            valueCell.classList.remove('text-danger','text-success');
            return;
        }
        const difference = Number(input.value) - Number(row.dataset.system);
        const differenceValue = difference * Number(row.dataset.price);
        cell.textContent = numberText(difference);
        valueCell.textContent = rupiahText(differenceValue);
        cell.classList.toggle('text-danger', difference < 0);
        cell.classList.toggle('text-success', difference > 0);
        valueCell.classList.toggle('text-danger', differenceValue < 0);
        valueCell.classList.toggle('text-success', differenceValue > 0);
    };
    const stateFor = input => {
        if (!states.has(input)) states.set(input, {timer: null, inFlight: null, saved: input.value});
        return states.get(input);
    };
    const save = input => {
        if (input.disabled || input.value === '') return Promise.resolve(true);
        const state = stateFor(input);
        clearTimeout(state.timer);
        if (state.inFlight) return state.inFlight.then(() => input.value === state.saved ? true : save(input));
        if (input.value === state.saved) return Promise.resolve(true);
        const value = input.value;
        const promise = fetch(input.dataset.saveUrl, {
            method: 'POST',
            keepalive: true,
            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
            body: JSON.stringify({item_id: input.closest('tr').dataset.itemId, actual_quantity: value})
        }).then(response => {
            if (!response.ok) throw new Error('save failed');
            return response.json();
        }).then(result => {
            if (!result.success) throw new Error('save failed');
            state.saved = value;
            toastr.success(result.message || 'Opname diinput');
            return true;
        }).catch(() => {
            toastr.error('Gagal menyimpan opname. Silakan coba lagi.');
            return false;
        }).finally(() => {
            state.inFlight = null;
            pending.delete(promise);
        });
        state.inFlight = promise;
        pending.add(promise);
        return promise;
    };

    inputs.forEach((input, index) => {
        stateFor(input);
        updateDifference(input);
        input.addEventListener('input', () => {
            updateDifference(input);
            const state = stateFor(input);
            clearTimeout(state.timer);
            state.timer = setTimeout(() => save(input), 250);
        });
        input.addEventListener('blur', () => save(input));
        input.addEventListener('keydown', event => {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            event.stopPropagation();
            const next = inputs[index + 1];
            save(input).then(saved => {
                if (saved && next) next.focus();
            });
        }, true);
    });

    window.addEventListener('beforeunload', () => {
        inputs.forEach(input => {
            const state = stateFor(input);
            clearTimeout(state.timer);
            if (!input.disabled && input.value !== '' && input.value !== state.saved && !state.inFlight) save(input);
        });
    });

    document.getElementById('close-opname-form')?.addEventListener('submit', async event => {
        const form = event.currentTarget;
        event.preventDefault();
        const results = await Promise.all([...inputs.map(save), ...pending]);
        if (results.some(result => !result)) { toastr.error('Ada data gagal disimpan. Periksa koneksi lalu coba lagi.'); return; }
        form.submit();
    });
})();
</script>
@endpush
