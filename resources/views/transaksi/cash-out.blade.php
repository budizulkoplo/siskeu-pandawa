@extends('layouts.app')

@section('content')
@php
    $incoming = $direction === 'in';
    $editing = ! $incoming && isset($editingTransaction);
    $detailInputs = old('details', $editing
        ? ($editingTransaction->details->isNotEmpty()
            ? $editingTransaction->details->map(fn ($detail) => [
                'coa_id' => $detail->coa_id,
                'description' => $detail->description,
                'quantity' => $detail->quantity,
                'unit_price' => $detail->unit_price,
            ])->all()
            : [[
                'coa_id' => $editingTransaction->coa_id,
                'description' => $editingTransaction->description,
                'quantity' => '1',
                'unit_price' => $editingTransaction->amount,
            ]])
        : [[
            'coa_id' => '',
            'description' => '',
            'quantity' => '1',
            'unit_price' => '',
        ]]);
@endphp

<div class="app-content-header">
    <div class="container-fluid">
        <h3 class="mb-0">Nota {{ $incoming ? 'Penerimaan' : 'Pengeluaran' }} - Pandawa</h3>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        @if(session('print_url'))
            <div class="alert alert-success d-flex justify-content-between align-items-center gap-3">
                <span>Transaksi kas berhasil disimpan. Nota siap dicetak.</span>
                <a class="btn btn-sm btn-success" href="{{ session('print_url') }}" target="_blank" rel="noopener">
                    <i class="bi bi-printer"></i> Cetak Nota
                </a>
            </div>
        @endif

        <div class="card card-info card-outline mb-4">
            <div class="card-header pt-1 pb-1">
                <div class="card-tools">
                    <button class="btn btn-sm btn-primary" type="button" id="btnTambahNota">
                        <i class="bi bi-file-earmark-plus"></i> Tambah Nota
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tbNotas" class="table table-sm table-striped table-hover w-100" style="font-size:small">
                        <thead>
                            <tr>
                                <th class="text-center">No</th>
                                <th>Nota No</th>
                                <th>Nama Transaksi</th>
                                <th>Detail</th>
                                <th class="text-center">Tanggal</th>
                                <th>Pembayaran</th>
                                <th class="text-center">Jatuh Tempo</th>
                                <th class="text-center">Bukti</th>
                                <th>Akun COA</th>
                                <th class="text-end">Total</th>
                                <th class="text-center">User</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $index => $row)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td>{{ $row->transaction_no }}</td>
                                    <td>{{ $row->transaction_name ?: $row->description }}</td>
                                    <td>
                                        @if($row->direction === 'out' && $row->details->isNotEmpty())
                                            {{ $row->details->pluck('description')->implode(', ') }}
                                        @else
                                            {{ $row->description }}
                                        @endif
                                    </td>
                                    <td class="text-center" data-order="{{ $row->transaction_date->format('Y-m-d') }}">{{ $row->transaction_date->format('d/m/Y') }}</td>
                                    <td>{{ $row->payment_method === 'tempo' ? 'Tempo' : 'Cash' }}</td>
                                    <td class="text-center" data-order="{{ $row->due_date?->format('Y-m-d') }}">{{ $row->due_date?->format('d/m/Y') ?: '-' }}</td>
                                    <td class="text-center">
                                        @if($row->attachment_path)
                                            <a href="{{ route('cash.out.attachment', $row) }}" title="Unduh bukti nota">
                                                <i class="bi bi-paperclip"></i> Unduh
                                            </a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        @if($row->direction === 'out')
                                            {{ $row->details->pluck('coa.name')->filter()->unique()->implode(', ') ?: '-' }}
                                        @else
                                            {{ $row->coa?->code }}{{ $row->coa ? ' - '.$row->coa->name : '-' }}
                                        @endif
                                    </td>
                                    <td class="text-end" data-order="{{ $row->amount }}">Rp {{ number_format((float) $row->amount, 2, ',', '.') }}</td>
                                    <td class="text-center">{{ $row->createdBy?->name ?: '-' }}</td>
                                    <td class="text-center text-nowrap">
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route($incoming ? 'cash.in.print' : 'cash.out.print', $row) }}" target="_blank" rel="noopener" title="Cetak nota">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        @unless($incoming)
                                            <button class="btn btn-sm btn-outline-warning btn-edit-nota" type="button" data-edit-url="{{ route('cash.out.edit', $row) }}" data-update-url="{{ route('cash.out.update', $row) }}" title="Edit transaksi">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" action="{{ route('cash.out.destroy', $row) }}" class="d-inline" onsubmit="return confirm('Hapus transaksi {{ $row->transaction_no }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus transaksi">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalNota" tabindex="-1" aria-labelledby="modalNotaTitle" aria-hidden="true">
    <div class="modal-dialog modal-xxl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="row g-0">
                <div class="col-lg-9">
                    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('cash.out.update', $editingTransaction) : route($incoming ? 'cash.in.store' : 'cash.out.store') }}" data-create-action="{{ route($incoming ? 'cash.in.store' : 'cash.out.store') }}" id="frmNota">
                        @csrf
                        @if($editing)
                            @method('PUT')
                            <input type="hidden" name="editing_transaction_id" value="{{ $editingTransaction->id }}">
                        @elseif(old('editing_transaction_id'))
                            <input type="hidden" name="editing_transaction_id" value="{{ old('editing_transaction_id') }}">
                        @endif
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalNotaTitle">{{ $editing ? 'Edit Nota Pengeluaran' : 'Form Nota '.($incoming ? 'Penerimaan' : 'Pengeluaran') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            @if($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="transactionNo">Nomor Nota</label>
                                    <input type="text" class="form-control form-control-sm" id="transactionNo" value="{{ $incoming ? 'Otomatis dibuat saat disimpan' : ($editing ? $editingTransaction->transaction_no : $nextTransactionNo) }}" readonly>
                                    <small class="text-danger" id="transactionNoError"></small>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="transactionDate">Tanggal *</label>
                                    <input type="date" class="form-control form-control-sm" name="transaction_date" id="transactionDate" value="{{ old('transaction_date', $editing ? $editingTransaction->transaction_date->format('Y-m-d') : now()->toDateString()) }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="transactionName">Nama Transaksi *</label>
                                    <input type="text" class="form-control form-control-sm" name="transaction_name" id="transactionName" value="{{ old('transaction_name', $editing ? $editingTransaction->transaction_name : '') }}" maxlength="255" placeholder="Contoh: Pembayaran listrik kantor" @unless($incoming) required @endunless>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="financialAccountId">Rekening / Kas</label>
                                    <select class="form-select form-select-sm" name="financial_account_id" id="financialAccountId"><option value="">-- Pilih Rekening --</option>@foreach($accounts as $account)<option value="{{ $account->id }}" @selected((string) old('financial_account_id') === (string) $account->id)>{{ $account->name }}</option>@endforeach</select>
                                </div>
                            </div>
                            @unless($incoming)
                                <div class="row g-3 mt-1">
                                    <div class="col-md-4">
                                        <label class="form-label" for="paymentMethod">Metode Pembayaran *</label>
                                        <select class="form-select form-select-sm" name="payment_method" id="paymentMethod" required>
                                            <option value="cash" @selected(old('payment_method', $editing ? $editingTransaction->payment_method : 'cash') === 'cash')>Cash</option>
                                            <option value="tempo" @selected(old('payment_method', $editing ? $editingTransaction->payment_method : 'cash') === 'tempo')>Tempo</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4" id="dueDateGroup" @if(old('payment_method', $editing ? $editingTransaction->payment_method : 'cash') !== 'tempo') hidden @endif>
                                        <label class="form-label" for="dueDate">Tanggal Jatuh Tempo *</label>
                                        <input type="date" class="form-control form-control-sm" name="due_date" id="dueDate" value="{{ old('due_date', $editing ? $editingTransaction->due_date?->format('Y-m-d') : '') }}" min="{{ old('transaction_date', $editing ? $editingTransaction->transaction_date->format('Y-m-d') : now()->toDateString()) }}" @if(old('payment_method', $editing ? $editingTransaction->payment_method : 'cash') === 'tempo') required @endif>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="receipt">Bukti Nota *</label>
                                        <input type="file" class="form-control form-control-sm" name="receipt" id="receipt" accept="image/jpeg,image/png,image/webp" @unless($editing) required @endunless>
                                        <small class="text-muted" id="receiptHelp">{{ $editing ? 'Opsional saat edit; kosongkan untuk mempertahankan bukti yang ada.' : 'JPG, PNG, atau WebP; maksimal 3 MB. Gambar dikompres otomatis.' }}</small>
                                        @if($editing && $editingTransaction->attachment_path)
                                            <a class="d-block small" id="currentReceipt" href="{{ route('cash.out.attachment', $editingTransaction) }}">Unduh bukti saat ini</a>
                                        @else
                                            <a class="d-block small" id="currentReceipt" hidden></a>
                                        @endif
                                        @error('receipt') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                            @endunless

                            <div class="cash-detail-heading d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Detail Transaksi</h6>
                                    <small class="text-muted">Satu nota mencatat satu transaksi kas.</small>
                                </div>
                                <span class="badge text-bg-light">Pembayaran {{ $incoming ? 'masuk' : 'keluar' }}</span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered cash-detail-table">
                                    <thead>
                                        @if($incoming)
                                            <tr>
                                                <th style="min-width:260px">Akun COA *</th>
                                                <th style="min-width:300px">Keterangan *</th>
                                                <th class="text-end" style="min-width:170px">Nominal *</th>
                                            </tr>
                                        @else
                                            <tr>
                                                <th style="min-width:240px">Akun COA *</th>
                                                <th style="min-width:250px">Keterangan *</th>
                                                <th class="text-end" style="min-width:110px">Qty *</th>
                                                <th class="text-end" style="min-width:150px">Harga Satuan *</th>
                                                <th class="text-end" style="min-width:150px">Subtotal</th>
                                                <th class="text-center" style="width:48px">
                                                    <button class="btn btn-sm btn-success" type="button" id="btnTambahDetail" title="Tambah detail">
                                                        <i class="bi bi-plus-lg"></i>
                                                    </button>
                                                </th>
                                            </tr>
                                        @endif
                                    </thead>
                                    @if($incoming)
                                        <tbody>
                                            <tr>
                                                <td>
                                                    <select class="form-select form-select-sm select2-coa" name="coa_id" id="coaId" required>
                                                        <option value="">-- Pilih Akun --</option>
                                                        @foreach($coas as $coa)
                                                            <option value="{{ $coa->id }}" @selected((string) old('coa_id') === (string) $coa->id)>{{ $coa->code }} - {{ $coa->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm" name="description" id="description" value="{{ old('description') }}" maxlength="255" placeholder="Keterangan penerimaan" required>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control form-control-sm text-end" name="amount" id="amount" value="{{ old('amount') }}" min="0.01" step="0.01" placeholder="0" required>
                                                </td>
                                            </tr>
                                        </tbody>
                                    @else
                                        <tbody id="cashDetailRows">
                                            @foreach($detailInputs as $index => $detail)
                                                <tr class="cash-detail-row">
                                                    <td>
                                                        <select class="form-select form-select-sm select2-detail-coa" name="details[{{ $index }}][coa_id]" required>
                                                            <option value="">-- Cari Akun COA --</option>
                                                            @foreach($coas as $coa)
                                                                <option value="{{ $coa->id }}" @selected((string) ($detail['coa_id'] ?? '') === (string) $coa->id)>{{ $coa->code }} - {{ $coa->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td><input type="text" class="form-control form-control-sm detail-description" name="details[{{ $index }}][description]" value="{{ $detail['description'] ?? '' }}" maxlength="255" placeholder="Keterangan detail pengeluaran" required></td>
                                                    <td><input type="number" class="form-control form-control-sm text-end detail-quantity" name="details[{{ $index }}][quantity]" value="{{ format_quantity_input($detail['quantity'] ?? '1') }}" min="0.001" step="0.001" required></td>
                                                    <td><input type="number" class="form-control form-control-sm text-end detail-unit-price" name="details[{{ $index }}][unit_price]" value="{{ $detail['unit_price'] ?? '' }}" min="0.01" step="0.01" placeholder="0" required></td>
                                                    <td><input type="text" class="form-control form-control-sm text-end detail-subtotal" value="Rp 0" readonly></td>
                                                    <td class="text-center"><button class="btn btn-sm btn-outline-danger btn-hapus-detail" type="button" title="Hapus detail"><i class="bi bi-trash"></i></button></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="4" class="text-end">Subtotal</th>
                                                <th class="text-end" id="cashSubtotal">Rp 0</th>
                                                <th></th>
                                            </tr>
                                            <tr class="table-info fw-bold">
                                                <th colspan="4" class="text-end">Grand Total</th>
                                                <th class="text-end" id="cashGrandTotal">Rp 0</th>
                                                <th></th>
                                            </tr>
                                        </tfoot>
                                    @endif
                                </table>
                                @unless($incoming)
                                    <template id="cashDetailTemplate">
                                        <tr class="cash-detail-row">
                                            <td>
                                                <select class="form-select form-select-sm select2-detail-coa" name="details[__INDEX__][coa_id]" required>
                                                    <option value="">-- Cari Akun COA --</option>
                                                    @foreach($coas as $coa)
                                                        <option value="{{ $coa->id }}">{{ $coa->code }} - {{ $coa->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control form-control-sm detail-description" name="details[__INDEX__][description]" maxlength="255" placeholder="Keterangan detail pengeluaran" required></td>
                                            <td><input type="number" class="form-control form-control-sm text-end detail-quantity" name="details[__INDEX__][quantity]" value="1" min="0.001" step="0.001" required></td>
                                            <td><input type="number" class="form-control form-control-sm text-end detail-unit-price" name="details[__INDEX__][unit_price]" min="0.01" step="0.01" placeholder="0" required></td>
                                            <td><input type="text" class="form-control form-control-sm text-end detail-subtotal" value="Rp 0,00" readonly></td>
                                            <td class="text-center"><button class="btn btn-sm btn-outline-danger btn-hapus-detail" type="button" title="Hapus detail"><i class="bi bi-trash"></i></button></td>
                                        </tr>
                                    </template>
                                @endunless
                            </div>
                            <div class="cash-form-note">
                                <i class="bi bi-info-circle"></i>
                                {{ $incoming ? 'Data meliputi tanggal, akun COA, keterangan, dan nominal.' : 'Tambahkan satu atau lebih detail. Subtotal dihitung dari qty × harga satuan; grand total adalah jumlah seluruh subtotal.' }}
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="bi bi-save"></i> <span id="submitNotaLabel">{{ $editing ? 'Simpan Perubahan' : 'Simpan Nota' }}</span>
                            </button>
                        </div>
                    </form>
                </div>

                <aside class="col-lg-3 cash-summary-panel">
                    <div class="cash-summary-title">
                        <i class="bi bi-receipt"></i>
                        <h6>Ringkasan Nota</h6>
                    </div>
                    <dl class="cash-summary-list">
                        <dt>Tanggal</dt>
                        <dd id="summaryDate">{{ \Carbon\Carbon::parse(old('transaction_date', now()->toDateString()))->format('d/m/Y') }}</dd>
                        <dt>Nama Transaksi</dt>
                        <dd id="summaryTransactionName">{{ old('transaction_name') ?: 'Belum diisi' }}</dd>
                        @if($incoming)
                            <dt>Keterangan</dt>
                            <dd id="summaryDescription">{{ old('description') ?: 'Belum diisi' }}</dd>
                            <dt>Akun COA</dt>
                            <dd id="summaryCoa">Belum dipilih</dd>
                        @else
                            <dt>Jumlah Detail</dt>
                            <dd id="summaryDetailCount">{{ count($detailInputs) }}</dd>
                        @endif
                    </dl>
                    <div class="cash-summary-total">
                        <span>Total Nota</span>
                        <strong id="summaryAmount">Rp 0</strong>
                    </div>
                    <p class="cash-summary-help">Ringkasan ini mengikuti input nota. Pastikan akun dan nominal sudah benar sebelum menyimpan.</p>
                </aside>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .modal-xxl { max-width: 95vw; }
    #modalNota .modal-dialog { height: calc(100% - var(--bs-modal-margin) * 2); }
    #modalNota .modal-content { height: 100%; max-height: 100%; }
    #modalNota .modal-content > .row { flex: 1 1 auto; height: 100%; min-height: 0; overflow: hidden; }
    #modalNota .modal-content > .row > .col-lg-9 { display: flex; width: 75%; min-width: 0; min-height: 0; }
    #modalNota #frmNota { display: flex; flex: 1 1 auto; flex-direction: column; width: 100%; min-width: 0; height: 100%; min-height: 0; }
    #modalNota #frmNota .modal-body { flex: 1 1 0; width: 100%; height: 0; min-width: 0; min-height: 0; overflow-y: auto; }
    #modalNota .cash-summary-panel { min-width: 0; max-height: 100%; overflow-y: auto; }
    .card-info.card-outline { border-top: 3px solid #0dcaf0; }
    .cash-detail-heading { margin: 24px 0 12px; }
    .cash-detail-table { margin-bottom: 0; vertical-align: middle; }
    .cash-detail-table tfoot th { padding: 10px 8px; }
    .cash-detail-table thead th { background: #f4f7f9; white-space: nowrap; }
    .cash-form-note { margin-top: 12px; padding: 10px 12px; border-radius: 4px; background: #f4f8fb; color: #64748b; font-size: 12px; }
    .cash-summary-panel { min-height: 100%; padding: 20px; border-left: 1px solid #e7eaec; background: #f8fafc; }
    .cash-summary-title { display: flex; align-items: center; gap: 9px; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0; }
    .cash-summary-title > i { color: #0d6efd; font-size: 20px; }
    .cash-summary-title h6 { margin: 0; font-weight: 700; }
    .cash-summary-list { margin: 18px 0; }
    .cash-summary-list dt { margin-top: 12px; color: #64748b; font-size: 11px; font-weight: 600; text-transform: uppercase; }
    .cash-summary-list dd { margin: 3px 0 0; overflow-wrap: anywhere; color: #243247; font-size: 13px; }
    .cash-summary-total { padding: 14px; border: 1px solid #cfe2ff; border-radius: 6px; background: #eff6ff; }
    .cash-summary-total span, .cash-summary-total strong { display: block; }
    .cash-summary-total span { color: #64748b; font-size: 12px; }
    .cash-summary-total strong { margin-top: 4px; color: #0d6efd; font-size: 21px; }
    .cash-summary-help { margin-top: 14px; color: #64748b; font-size: 12px; }
    @media (max-width: 991.98px) {
        #modalNota .modal-content > .row { overflow-y: auto; }
        #modalNota .modal-content > .row > .col-lg-9 { display: block; width: 100%; min-height: auto; }
        #modalNota #frmNota { display: block; height: auto; min-height: auto; }
        #modalNota #frmNota .modal-body { height: auto; overflow: visible; }
        #modalNota .cash-summary-panel { max-height: none; overflow: visible; }
        .cash-summary-panel { border-top: 1px solid #e7eaec; border-left: 0; }
    }
</style>
@endpush

@push('scripts')
<script>
    $(function () {
        $('#tbNotas').DataTable({
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            responsive: true,
            autoWidth: false,
            order: [[3, 'desc']],
            columnDefs: [{ targets: [0, 11], orderable: false }],
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ transaksi',
                infoEmpty: 'Belum ada transaksi.',
                zeroRecords: 'Transaksi tidak ditemukan.',
                emptyTable: 'Belum ada transaksi.',
                paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' }
            }
        });

        const modalElement = document.getElementById('modalNota');
        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
        const form = document.getElementById('frmNota');
        const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const transactionDate = document.getElementById('transactionDate');
        const transactionNo = document.getElementById('transactionNo');
        const coa = $('#coaId');

        if (coa.length) {
            coa.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: '-- Cari Akun COA --',
                allowClear: true,
                dropdownParent: $('#modalNota')
            });
        }

        @unless($incoming)
            const transactionName = document.getElementById('transactionName');
            const paymentMethod = document.getElementById('paymentMethod');
            const dueDateGroup = document.getElementById('dueDateGroup');
            const dueDate = document.getElementById('dueDate');
            const detailRows = document.getElementById('cashDetailRows');
            const detailTemplate = document.getElementById('cashDetailTemplate');
            let nextDetailIndex = Array.from(detailRows.querySelectorAll('[name^="details["]'))
                .reduce(function (maximum, input) {
                    const match = input.name.match(/^details\[(\d+)\]/);
                    return match ? Math.max(maximum, Number(match[1]) + 1) : maximum;
                }, 0);
            $('#paymentMethod').select2({
                theme: 'bootstrap-5',
                width: '100%',
                minimumResultsForSearch: Infinity,
                dropdownParent: $('#modalNota')
            });

            function initDetailCoaSelects(scope) {
                $(scope).find('.select2-detail-coa').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: '-- Cari Akun COA --',
                    dropdownParent: $('#modalNota')
                });
            }

            function replaceDetailRows(details) {
                detailRows.querySelectorAll('.select2-detail-coa').forEach(function (select) {
                    if ($(select).data('select2')) $(select).select2('destroy');
                });
                detailRows.innerHTML = '';

                details.forEach(function (detail, index) {
                    const row = detailTemplate.content.firstElementChild.cloneNode(true);
                    row.innerHTML = row.innerHTML.replace(/__INDEX__/g, String(index));
                    row.querySelector('.detail-description').value = detail.description || '';
                    row.querySelector('.detail-quantity').value = detail.quantity || '1';
                    row.querySelector('.detail-unit-price').value = detail.unit_price || '';
                    detailRows.appendChild(row);
                    initDetailCoaSelects(row);
                    $(row).find('.select2-detail-coa').val(detail.coa_id || null).trigger('change');
                });

                nextDetailIndex = details.length;
                recalculateDetails();
            }

            function updatePaymentFields() {
                const isTempo = paymentMethod.value === 'tempo';
                dueDateGroup.hidden = !isTempo;
                dueDate.required = isTempo;
                dueDate.min = transactionDate.value;
                if (!isTempo) dueDate.value = '';
            }

            async function refreshTransactionNumber() {
                document.getElementById('transactionNoError').textContent = '';
                transactionNo.value = '';

                try {
                    const response = await fetch('{{ route('cash.out.number') }}?date=' + encodeURIComponent(transactionDate.value), {
                        headers: { Accept: 'application/json' }
                    });
                    if (!response.ok) throw new Error('Nomor nota belum dapat dimuat. Coba ubah tanggal atau muat ulang halaman.');
                    const result = await response.json();
                    transactionNo.value = result.transaction_no;
                } catch (error) {
                    document.getElementById('transactionNoError').textContent = error.message;
                }
            }

            paymentMethod.addEventListener('change', updatePaymentFields);
            transactionDate.addEventListener('change', function () {
                updatePaymentFields();
                refreshTransactionNumber();
            });

            function recalculateDetails() {
                let grandTotal = 0;
                const rows = detailRows.querySelectorAll('.cash-detail-row');

                rows.forEach(function (row) {
                    const quantity = Number(row.querySelector('.detail-quantity').value) || 0;
                    const unitPrice = Number(row.querySelector('.detail-unit-price').value) || 0;
                    const subtotal = Math.round(quantity * unitPrice * 100) / 100;
                    grandTotal += subtotal;
                    row.querySelector('.detail-subtotal').value = currency.format(subtotal);
                });

                document.getElementById('cashSubtotal').textContent = currency.format(grandTotal);
                document.getElementById('cashGrandTotal').textContent = currency.format(grandTotal);
                document.getElementById('summaryAmount').textContent = currency.format(grandTotal);
                document.getElementById('summaryDetailCount').textContent = rows.length;
            }

            initDetailCoaSelects(detailRows);
            recalculateDetails();

            document.getElementById('btnTambahDetail').addEventListener('click', function () {
                const index = nextDetailIndex++;
                const row = detailTemplate.content.firstElementChild.cloneNode(true);
                row.innerHTML = row.innerHTML.replaceAll('__INDEX__', String(index));
                detailRows.appendChild(row);
                initDetailCoaSelects(row);
                recalculateDetails();
            });

            detailRows.addEventListener('input', function (event) {
                if (event.target.matches('.detail-quantity, .detail-unit-price')) recalculateDetails();
            });
            detailRows.addEventListener('change', function (event) {
                if (event.target.matches('.detail-quantity, .detail-unit-price')) recalculateDetails();
            });
            detailRows.addEventListener('click', function (event) {
                const button = event.target.closest('.btn-hapus-detail');
                if (!button) return;

                const rows = detailRows.querySelectorAll('.cash-detail-row');
                if (rows.length === 1) {
                    const row = rows[0];
                    $(row).find('.select2-detail-coa').val(null).trigger('change');
                    row.querySelector('.detail-description').value = '';
                    row.querySelector('.detail-quantity').value = '1';
                    row.querySelector('.detail-unit-price').value = '';
                } else {
                    const row = button.closest('.cash-detail-row');
                    $(row).find('.select2-detail-coa').select2('destroy');
                    row.remove();
                }
                recalculateDetails();
            });

            $(detailRows).on('select2:select select2:clear', '.select2-detail-coa', recalculateDetails);

            document.querySelectorAll('.btn-edit-nota').forEach(function (button) {
                button.addEventListener('click', async function () {
                    button.disabled = true;
                    try {
                        const response = await fetch(button.dataset.editUrl, {
                            headers: { Accept: 'application/json' }
                        });
                        if (!response.ok) throw new Error('Data transaksi gagal dimuat.');
                        const transaction = await response.json();

                        form.reset();
                        form.action = button.dataset.updateUrl;
                        let methodOverride = form.querySelector('input[name="_method"]');
                        if (!methodOverride) {
                            methodOverride = document.createElement('input');
                            methodOverride.type = 'hidden';
                            methodOverride.name = '_method';
                            form.appendChild(methodOverride);
                        }
                        methodOverride.value = 'PUT';

                        let editingId = form.querySelector('input[name="editing_transaction_id"]');
                        if (!editingId) {
                            editingId = document.createElement('input');
                            editingId.type = 'hidden';
                            editingId.name = 'editing_transaction_id';
                            form.appendChild(editingId);
                        }
                        editingId.value = button.dataset.updateUrl.split('/').pop();

                        transactionNo.value = transaction.transaction_no;
                        transactionDate.value = transaction.transaction_date;
                        transactionName.value = transaction.transaction_name || '';
                        paymentMethod.value = transaction.payment_method || 'cash';
                        $('#paymentMethod').trigger('change');
                        dueDate.value = transaction.due_date || '';
                        updatePaymentFields();
                        replaceDetailRows(transaction.details);

                        const receipt = document.getElementById('receipt');
                        const receiptHelp = document.getElementById('receiptHelp');
                        const currentReceipt = document.getElementById('currentReceipt');
                        receipt.required = false;
                        receiptHelp.textContent = 'Opsional saat edit; kosongkan untuk mempertahankan bukti yang ada.';
                        currentReceipt.hidden = !transaction.attachment_url;
                        currentReceipt.href = transaction.attachment_url || '#';
                        currentReceipt.textContent = 'Unduh bukti saat ini';
                        document.getElementById('modalNotaTitle').textContent = 'Edit Nota Pengeluaran';
                        document.getElementById('submitNotaLabel').textContent = 'Simpan Perubahan';
                        refreshSummary();
                        modal.show();
                    } catch (error) {
                        window.alert(error.message);
                    } finally {
                        button.disabled = false;
                    }
                });
            });
        @endunless

        function refreshSummary() {
            const date = transactionDate.value;
            document.getElementById('summaryDate').textContent = date
                ? new Intl.DateTimeFormat('id-ID').format(new Date(date + 'T00:00:00'))
                : 'Belum diisi';
            @unless($incoming)
                document.getElementById('summaryTransactionName').textContent = transactionName.value.trim() || 'Belum diisi';
            @else
                const description = document.getElementById('description').value.trim();
                const amount = Number(document.getElementById('amount').value) || 0;
                document.getElementById('summaryDescription').textContent = description || 'Belum diisi';
                document.getElementById('summaryCoa').textContent = coa.val() ? coa.find(':selected').text() : 'Belum dipilih';
                document.getElementById('summaryAmount').textContent = currency.format(amount);
            @endunless
        }

        form.addEventListener('input', refreshSummary);
        form.addEventListener('change', refreshSummary);
        coa.on('select2:select select2:clear', refreshSummary);

        document.getElementById('btnTambahNota').addEventListener('click', function () {
            form.querySelector('input[name="_method"]')?.remove();
            form.querySelector('input[name="editing_transaction_id"]')?.remove();
            form.action = form.dataset.createAction;
            form.reset();
            if (coa.length) coa.val(null).trigger('change');
            transactionDate.value = '{{ now()->toDateString() }}';
            @unless($incoming)
                replaceDetailRows([{ coa_id: '', description: '', quantity: '1', unit_price: '' }]);
                $('#paymentMethod').val('cash').trigger('change');
                updatePaymentFields();
                refreshTransactionNumber();
                document.getElementById('receipt').required = true;
                document.getElementById('receiptHelp').textContent = 'JPG, PNG, atau WebP; maksimal 3 MB. Gambar dikompres otomatis.';
                document.getElementById('currentReceipt').hidden = true;
                document.getElementById('modalNotaTitle').textContent = 'Form Nota Pengeluaran';
                document.getElementById('submitNotaLabel').textContent = 'Simpan Nota';
                recalculateDetails();
            @endunless
            refreshSummary();
            modal.show();
        });

        @if($errors->any())
            modal.show();
        @endif

        refreshSummary();
        @unless($incoming)
            updatePaymentFields();
        @endunless
    });
</script>
@endpush
