@extends('layouts.app')

@section('content')
@php
    $labels = [
        'users' => 'User',
        'coa' => 'COA',
        'kategori' => 'Kategori',
        'lokasi' => 'Lokasi',
        'barang' => 'Barang',
        'supplier' => 'Supplier',
        'customer' => 'Customer',
        'doctor' => 'Dokter',
        'pegawai' => 'Pegawai',
        'rekening' => 'Rekening',
        'erp' => 'ERP Master',
    ];
    $label = $labels[$type];
@endphp

<div class="app-content-header">
    <div class="container-fluid">
        <h3 class="mb-0">Master {{ $label }}</h3>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                {{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card card-info card-outline mb-4">
            <div class="card-header pt-1 pb-1">
                <div class="card-tools">
                    @if($type === 'barang')
                        <a href="{{ route('master.barang.export') }}" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-file-earmark-excel"></i> Unduh Excel
                        </a>
                    @endif
                    <button type="button" class="btn btn-sm btn-primary" id="btnAddMaster">
                        <i class="bi bi-plus-circle"></i> Tambah {{ $label }}
                    </button>
                </div>
            </div>

            <div class="card-body {{ $type === 'barang' ? 'px-0 pt-1 pb-2' : '' }}">
                @if($type === 'coa')
                    @php
                        $coaIds = $data['rows']->pluck('id')->map(fn ($id) => (int) $id)->all();
                        $coaTree = $data['rows']->groupBy(fn ($account) => $account->parent_id && in_array((int) $account->parent_id, $coaIds, true)
                            ? (int) $account->parent_id
                            : 0);
                    @endphp
                    <div class="coa-toolbar">
                        <div class="input-group input-group-sm coa-search">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="search" id="coaSearch" class="form-control" placeholder="Cari kode atau nama akun..." autocomplete="off">
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary" id="coaExpand"><i class="bi bi-plus-square"></i> Buka semua</button>
                            <button type="button" class="btn btn-outline-secondary" id="coaCollapse"><i class="bi bi-dash-square"></i> Tutup semua</button>
                        </div>
                        <span class="coa-summary" id="coaSummary">{{ $data['rows']->count() }} akun</span>
                    </div>
                    <div id="coaTree" class="coa-tree">
                        @if($data['rows']->isEmpty())
                            <div class="text-center text-muted py-4">Belum ada akun COA.</div>
                        @else
                            <ul class="coa-list">
                                @include('master._coa-tree', ['coaTree' => $coaTree, 'parentId' => 0, 'path' => []])
                            </ul>
                        @endif
                    </div>
                @else
                    <div class="table-responsive">
                        <table id="masterTable" class="table table-sm table-hover w-100" style="font-size: 0.85rem;">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    @if($type === 'users')
                                        <th>Username</th><th>Nama</th><th>Email</th><th>Role</th><th>Status</th>
                                    @elseif($type === 'kategori')
                                        <th>Kode</th><th>Nama Kategori</th><th>Deskripsi</th><th>Status</th>
                                    @elseif($type === 'lokasi')
                                        <th>Kode</th><th>Nama Lokasi</th><th>Rumah Sakit/Klinik</th><th>Alamat</th><th>Status</th>
                                    @elseif($type === 'barang')
                                        <th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th><th>Harga Beli</th><th>Harga Jual 1</th><th>Harga Jual 2</th><th>Status</th>
                                    @elseif($type === 'customer')
                                        <th>Kode</th><th>Nama Customer</th><th>Kategori</th><th>PIC</th><th>Lokasi Stok</th><th>Status</th>
                                    @elseif($type === 'doctor')
                                        <th>Kode</th><th>Nama Dokter</th><th>Rumah Sakit/Klinik</th><th>Spesialis</th><th>Fee</th><th>Status</th>
                                    @elseif($type === 'pegawai')
                                        <th>NIP</th><th>Nama Pegawai</th><th>Jabatan</th><th>Telepon</th><th>Akun Mobile</th><th>Status</th>
                                    @elseif($type === 'rekening')
                                        <th>Kode</th><th>Nama Rekening</th><th>Bank</th><th>No. Rekening</th><th>Saldo Awal</th><th>Saldo</th><th>Status</th>
                                    @elseif($type === 'supplier')
                                        <th>Kode</th><th>Nama {{ $label }}</th><th>Telepon</th><th>Email</th><th>Status</th>
                                    @elseif($type === 'erp')
                                        <th>Kode</th><th>Nama Transaksi</th><th>Arah</th><th>COA</th><th>Status</th>
                                    @endif
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['rows'] as $index => $row)
                                    @php
                                        $rowJson = json_encode($row->toArray(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                    @endphp
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        @if($type === 'users')
                                            <td>{{ $row->username }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->email ?: '-' }}</td>
                                            <td>{{ $row->roles->pluck('name')->join(', ') ?: '-' }}</td>
                                            <td><span class="badge {{ $row->status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($row->status ?: 'aktif') }}</span></td>
                                        @elseif($type === 'kategori')
                                            <td>{{ $row->code }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->description ?: '-' }}</td>
                                            <td><span class="badge bg-success">Aktif</span></td>
                                        @elseif($type === 'lokasi')
                                            <td>{{ $row->code }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->customer?->name ?: '-' }}</td>
                                            <td>{{ $row->address ?: '-' }}</td>
                                            <td><span class="badge {{ $row->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        @elseif($type === 'barang')
                                            <td>{{ $row->code }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->category->name ?? '-' }}</td>
                                            <td>{{ $row->unit }}</td>
                                            <td class="text-end">Rp {{ number_format((float) $row->purchase_price, 0, ',', '.') }}</td>
                                            <td class="text-end">Rp {{ number_format((float) $row->sale_price, 0, ',', '.') }}</td>
                                            <td class="text-end">Rp {{ number_format((float) $row->sale_price_2, 0, ',', '.') }}</td>
                                            <td><span class="badge {{ $row->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        @elseif($type === 'customer')
                                            <td>{{ $row->code }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ ucwords(str_replace('_', ' ', $row->category)) }}</td>
                                            <td>{{ $row->pic ?: '-' }}</td>
                                            <td>{{ $row->location?->name ?: '-' }}</td>
                                            <td><span class="badge {{ $row->status !== 'nonaktif' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($row->status ?: 'aktif') }}</span></td>
                                        @elseif($type === 'doctor')
                                            <td>{{ $row->code ?: '-' }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->customer?->name ?: '-' }}</td>
                                            <td>{{ $row->specialty ?: '-' }}</td>
                                            <td>{{ number_format((float) $row->fee_percent, 2, ',', '.') }}%</td>
                                            <td><span class="badge {{ $row->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        @elseif($type === 'pegawai')
                                            <td>{{ $row->employee_no }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->position ?: '-' }}</td>
                                            <td>{{ $row->phone ?: '-' }}</td>
                                            <td>
                                                @if($row->user)
                                                    {{ $row->user->username }}
                                                    <span class="badge {{ $row->user->status === 'aktif' && $row->status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">{{ $row->user->status === 'aktif' && $row->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}</span>
                                                @else
                                                    Belum dibuat
                                                @endif
                                            </td>
                                            <td><span class="badge {{ $row->status !== 'nonaktif' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($row->status ?: 'aktif') }}</span></td>
                                        @elseif($type === 'rekening')
                                            <td>{{ $row->code }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->bank_name ?: '-' }}</td>
                                            <td>{{ $row->account_number ?: '-' }}</td>
                                            <td class="text-end">Rp {{ number_format((float) $row->opening_balance, 0, ',', '.') }}</td>
                                            <td class="text-end">Rp {{ number_format((float) $row->current_balance, 0, ',', '.') }}</td>
                                            <td><span class="badge {{ $row->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        @elseif($type === 'supplier')
                                            <td>{{ $row->code }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->phone ?: '-' }}</td>
                                            <td>{{ $row->email ?: '-' }}</td>
                                            <td><span class="badge {{ $row->status !== 'nonaktif' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($row->status ?: 'aktif') }}</span></td>
                                        @elseif($type === 'erp')
                                            <td>{{ $row->code }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->direction === 'in' ? 'Masuk' : 'Keluar' }}</td>
                                            <td>{{ $row->coa->code ?? '-' }}</td>
                                            <td><span class="badge {{ $row->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        @endif
                                        <td class="text-center text-nowrap">
                                            <button type="button" class="btn btn-sm btn-warning editMaster" data-id="{{ $row->id }}" data-row="{{ $rowJson }}" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" action="{{ route('master.'.$type.'.destroy', $row->id) }}" class="d-inline" onsubmit="return confirm('Hapus data {{ $label }} ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="masterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('master.'.$type.'.store') }}" id="masterForm">
                @csrf
                <input type="hidden" name="id" id="masterId">

                <div class="modal-header">
                    <h5 class="modal-title"><span id="modalTitle">Tambah</span> {{ $label }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-2">
                        @if($type === 'users')
                            <div class="col-md-6"><label class="form-label">Username <span class="text-danger">*</span></label><input name="username" class="form-control form-control-sm" required maxlength="80"></div>
                            <div class="col-md-6"><label class="form-label">Nama <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required maxlength="150"></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input name="email" type="email" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Role</label><select name="role" class="form-select form-select-sm"><option value="">-- Pilih Role --</option>@foreach($data['roles'] as $role)<option value="{{ $role->name }}">{{ $role->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label">Password <span class="text-danger password-required">*</span></label><input name="password" type="password" class="form-control form-control-sm" minlength="6" id="masterPassword"><small class="text-muted">Kosongkan saat edit jika tidak diubah.</small></div>
                        @elseif($type === 'coa')
                            <div class="col-md-6"><label class="form-label">Kode <span class="text-danger">*</span></label><input name="code" class="form-control form-control-sm" required maxlength="50"></div>
                            <div class="col-md-6"><label class="form-label">Nama COA <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required maxlength="150"></div>
                            <div class="col-md-6"><label class="form-label">Tipe <span class="text-danger">*</span></label><select name="type" class="form-select form-select-sm" required><option value="asset">Asset</option><option value="liability">Liability</option><option value="equity">Equity</option><option value="income">Income</option><option value="expense">Expense</option></select></div>
                            <div class="col-md-6"><label class="form-label">COA Induk</label><select name="parent_id" class="form-select form-select-sm"><option value="">-- Tanpa Induk --</option>@foreach($data['rows'] as $parent)<option value="{{ $parent->id }}">{{ $parent->code }} - {{ $parent->name }}</option>@endforeach</select></div>
                        @elseif($type === 'kategori')
                            <div class="col-md-6"><label class="form-label">Kode <span class="text-danger">*</span></label><input name="code" class="form-control form-control-sm" required maxlength="50"></div>
                            <div class="col-md-6"><label class="form-label">Nama Kategori <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required maxlength="150"></div>
                            <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
                        @elseif($type === 'lokasi')
                            <div class="col-md-6"><label class="form-label">Kode <span class="text-danger">*</span></label><input name="code" class="form-control form-control-sm" required maxlength="50"></div>
                            <div class="col-md-6"><label class="form-label">Nama Lokasi <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required maxlength="150"></div>
                            <div class="col-12"><label class="form-label">Gudang untuk Rumah Sakit/Klinik</label><select name="customer_id" class="form-select form-select-sm"><option value="">-- Gudang umum / belum terkait --</option>@foreach($data['customers'] as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->location ? ' — terhubung ke '.$customer->location->name : '' }}</option>@endforeach</select><small class="text-muted">Satu customer hanya dapat terhubung ke satu lokasi gudang aktif.</small></div>
                            <div class="col-12"><label class="form-label">Alamat</label><textarea name="address" class="form-control form-control-sm" rows="2"></textarea></div>
                            <div class="col-md-6"><label class="form-label">Status</label><select name="is_active" class="form-select form-select-sm"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                        @elseif($type === 'barang')
                            <div class="col-md-6"><label class="form-label">Kode Barang <span class="text-danger">*</span></label><input name="code" class="form-control form-control-sm" required maxlength="50"></div>
                            <div class="col-md-6"><label class="form-label">Nama Barang <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required maxlength="150"></div>
                            <div class="col-md-6"><label class="form-label">Kategori</label><select name="category_id" class="form-select form-select-sm"><option value="">-- Pilih Kategori --</option>@foreach($data['categories'] as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label">Supplier Utama</label><select name="supplier_id" class="form-select form-select-sm"><option value="">-- Pilih Supplier --</option>@foreach($data['suppliers'] as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></div>
                            <div class="col-md-4"><label class="form-label">Satuan <span class="text-danger">*</span></label><input name="unit" class="form-control form-control-sm" value="pcs" required maxlength="30"></div>
                            <div class="col-md-4"><label class="form-label">Stok Minimum</label><input name="minimum_stock" type="number" step=".001" min="0" class="form-control form-control-sm" value="0"></div>
                            <div class="col-md-4"><label class="form-label">Status</label><select name="is_active" class="form-select form-select-sm"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                            <div class="col-md-6"><label class="form-label">Harga Beli</label><input name="purchase_price" type="number" min="0" class="form-control form-control-sm" value="0"></div>
                            <div class="col-md-6"><label class="form-label">Harga Jual 1</label><input name="sale_price" type="number" min="0" class="form-control form-control-sm" value="0"></div>
                            <div class="col-md-6"><label class="form-label">Harga Jual 2</label><input name="sale_price_2" type="number" min="0" class="form-control form-control-sm" value="0"></div>
                        @elseif($type === 'customer')
                            <div class="col-md-3"><label class="form-label">Kategori <span class="text-danger">*</span></label><select name="category" class="form-select form-select-sm" required><option value="rumah_sakit">Rumah Sakit</option><option value="klinik">Klinik</option><option value="pt">PT</option><option value="cv">CV</option><option value="perorangan">Perorangan</option></select></div>
                            <div class="col-md-9"><label class="form-label">Nama Customer <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required maxlength="150"></div>
                            <div class="col-12"><label class="form-label">Alamat</label><textarea name="address" class="form-control form-control-sm" rows="2"></textarea></div>
                            <div class="col-md-4"><label class="form-label">Telepon</label><input name="phone" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">Email</label><input name="email" type="email" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">PIC</label><input name="pic" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">NPWP</label><input name="npwp" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                            <div class="col-12"><label class="form-label">Catatan</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
                        @elseif($type === 'supplier')
                            <div class="col-md-6"><label class="form-label">Kode <span class="text-danger">*</span></label><input name="code" class="form-control form-control-sm" required maxlength="50"></div>
                            <div class="col-md-6"><label class="form-label">Nama Supplier <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required maxlength="150"></div>
                            <div class="col-12"><label class="form-label">Alamat</label><textarea name="address" class="form-control form-control-sm" rows="2"></textarea></div>
                            <div class="col-md-4"><label class="form-label">Telepon</label><input name="phone" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">Email</label><input name="email" type="email" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">PIC</label><input name="pic" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">NPWP</label><input name="npwp" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                        @elseif($type === 'doctor')
                            <div class="col-md-6"><label class="form-label">Rumah Sakit/Klinik <span class="text-danger">*</span></label><select name="customer_id" class="form-select form-select-sm" required><option value="">-- Pilih Customer --</option>@foreach($data['customers'] as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label">Fee % <span class="text-danger">*</span></label><input name="fee_percent" type="number" min="0" max="100" step=".001" class="form-control form-control-sm" value="0" required></div>
                            <div class="col-md-6"><label class="form-label">Nama Dokter <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required></div>
                            <div class="col-md-6"><label class="form-label">Spesialis</label><input name="specialty" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Telepon</label><input name="phone" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input name="email" type="email" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Status</label><select name="is_active" class="form-select form-select-sm"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                        @elseif($type === 'pegawai')
                            <div class="col-md-4"><label class="form-label">NIP <span class="text-danger">*</span></label><input name="employee_no" class="form-control form-control-sm" required></div>
                            <div class="col-md-5"><label class="form-label">Nama Pegawai <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required></div>
                            <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                            <div class="col-md-6"><label class="form-label">Jabatan</label><input name="position" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Telepon</label><input name="phone" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input name="email" type="email" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label">Alamat</label><input name="address" class="form-control form-control-sm"></div>
                            <div class="col-12"><hr class="my-1"><strong>Akun Login Pegawai</strong><small class="d-block text-muted">Akun ini digunakan untuk masuk ke Pandawa Mobile.</small></div>
                            <div class="col-md-6"><label class="form-label">Username</label><input name="login_username" class="form-control form-control-sm" maxlength="80" autocomplete="off"></div>
                            <div class="col-md-6"><label class="form-label">Password</label><input name="login_password" type="password" class="form-control form-control-sm" minlength="8" autocomplete="new-password"><small class="text-muted">Minimal 8 karakter. Saat edit, kosongkan agar password tetap.</small></div>
                            <div class="col-md-6"><label class="form-label">Status login</label><select name="login_status" class="form-select form-select-sm"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                            <div class="col-12 d-none" id="removeEmployeeLoginWrap"><div class="form-check"><input class="form-check-input" type="checkbox" name="remove_login_access" value="1" id="removeEmployeeLogin"><label class="form-check-label text-danger" for="removeEmployeeLogin">Cabut akses login Mobile (akun user tetap tersimpan)</label></div></div>
                        @elseif($type === 'rekening')
                            <div class="col-md-4"><label class="form-label">Kode <span class="text-danger">*</span></label><input name="code" class="form-control form-control-sm" required></div>
                            <div class="col-md-8"><label class="form-label">Nama Rekening <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><label class="form-label">Bank</label><input name="bank_name" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">Nomor Rekening</label><input name="account_number" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label">COA</label><select name="coa_id" class="form-select form-select-sm"><option value="">-- Pilih COA --</option>@foreach($data['coas'] as $coa)<option value="{{ $coa->id }}">{{ $coa->code }} - {{ $coa->name }}</option>@endforeach</select></div>
                            <div class="col-md-4"><label class="form-label">Saldo Awal</label><input name="opening_balance" type="number" step=".01" class="form-control form-control-sm" value="0"></div>
                            <div class="col-md-4"><label class="form-label">Status</label><select name="is_active" class="form-select form-select-sm"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                        @elseif($type === 'erp')
                            <div class="col-md-6"><label class="form-label">Kode <span class="text-danger">*</span></label><input name="code" class="form-control form-control-sm" required maxlength="50"></div>
                            <div class="col-md-6"><label class="form-label">Nama Transaksi <span class="text-danger">*</span></label><input name="name" class="form-control form-control-sm" required maxlength="150"></div>
                            <div class="col-md-6"><label class="form-label">Arah <span class="text-danger">*</span></label><select name="direction" class="form-select form-select-sm" required><option value="in">Masuk</option><option value="out">Keluar</option></select></div>
                            <div class="col-md-6"><label class="form-label">COA</label><select name="coa_id" class="form-select form-select-sm"><option value="">-- Pilih COA --</option>@foreach($data['coas'] as $coa)<option value="{{ $coa->id }}">{{ $coa->code }} - {{ $coa->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label">Status</label><select name="is_active" class="form-select form-select-sm"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                        @endif
                    </div>
                </div>

                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save"></i> <span id="submitText">Simpan</span></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@if($type === 'coa')
@push('styles')
<style>
    .coa-toolbar { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:14px; }
    .coa-search { width:min(100%, 360px); }
    .coa-summary { margin-left:auto; color:#6c757d; font-size:12px; }
    .coa-tree { overflow-x:auto; }
    .coa-list, .coa-children { list-style:none; margin:0; padding:0; }
    .coa-children { margin-left:22px; padding-left:20px; border-left:1px solid #dee2e6; }
    .coa-item { position:relative; }
    .coa-children > .coa-item:before { content:''; position:absolute; left:-20px; top:17px; width:19px; border-top:1px solid #dee2e6; }
    .coa-node { display:flex; align-items:center; justify-content:space-between; gap:8px; min-height:36px; padding:3px 6px; border-bottom:1px solid #edf0f2; border-radius:3px; }
    .coa-node:hover { background:#f8f9fa; }
    .coa-main { display:flex; align-items:center; gap:8px; min-width:0; }
    .coa-toggle, .coa-spacer { width:22px; min-width:22px; text-align:center; }
    .coa-toggle { border:0; background:transparent; color:#6c757d; padding:0; }
    .coa-toggle:hover { color:#0d6efd; }
    .coa-folder { color:#e0a800; width:16px; }
    .coa-code { min-width:90px; font-weight:700; font-family:monospace; }
    .coa-name { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .coa-meta { display:flex; align-items:center; gap:5px; white-space:nowrap; }
    .coa-type { font-size:11px; padding:3px 7px; border-radius:10px; background:#eef1f4; color:#495057; }
    .coa-actions { display:flex; align-items:center; gap:3px; white-space:nowrap; opacity:.7; }
    .coa-actions form { display:inline-block; margin:0; }
    .coa-actions .btn { padding:2px 6px; line-height:1.4; }
    .coa-node:hover .coa-actions, .coa-actions:focus-within { opacity:1; }
    .coa-item.is-collapsed > .coa-children { display:none; }
    .coa-item.is-filtered { display:none; }
    @media (max-width:768px) {
        .coa-search { width:100%; }
        .coa-summary { width:100%; margin-left:0; }
        .coa-actions { opacity:1; }
    }
</style>
@endpush
@endif

@push('scripts')
<script>
    $(function () {
        const modalElement = document.getElementById('masterModal');
        const masterModal = bootstrap.Modal.getOrCreateInstance(modalElement);
        const form = document.getElementById('masterForm');
        @if($type === 'pegawai')
            const loginUsername = form.querySelector('[name="login_username"]');
            const loginPassword = form.querySelector('[name="login_password"]');
            const removeLoginAccess = form.querySelector('[name="remove_login_access"]');
            const removeLoginWrap = document.getElementById('removeEmployeeLoginWrap');
            let hasLinkedLogin = false;

            function updateLoginRequirements() {
                loginUsername.required = hasLinkedLogin && !removeLoginAccess.checked;
                loginPassword.required = !hasLinkedLogin && loginUsername.value.trim() !== '';
            }

            loginUsername.addEventListener('input', updateLoginRequirements);
            removeLoginAccess.addEventListener('change', updateLoginRequirements);
        @endif
        @if($type !== 'coa')
            $('#masterTable').DataTable({
                responsive: true,
                autoWidth: false,
                pageLength: @json($type === 'barang' ? 50 : 10),
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                order: [[1, 'asc']],
                language: {
                    emptyTable: 'Belum ada data {{ strtolower($label) }}',
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' }
                },
                columnDefs: [
                    { targets: 0, className: 'dt-body-center dt-head-center' },
                    { targets: -1, orderable: false, searchable: false, className: 'text-center' }
                ]
            });
        @else
            const tree = document.getElementById('coaTree');
            const items = Array.from(tree.querySelectorAll('.coa-item'));
            const summary = document.getElementById('coaSummary');
            const defaultSummary = summary ? summary.textContent.trim() : '';

            function setExpanded(item, expanded) {
                item.classList.toggle('is-collapsed', !expanded);
                const toggle = item.querySelector(':scope > .coa-node .coa-toggle');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    toggle.querySelector('i').className = expanded ? 'bi bi-chevron-down' : 'bi bi-chevron-right';
                }
            }

            tree.querySelectorAll('.coa-toggle').forEach(function (toggle) {
                toggle.addEventListener('click', function () {
                    const item = this.closest('.coa-item');
                    setExpanded(item, item.classList.contains('is-collapsed'));
                });
            });

            $('#coaExpand').on('click', function () { items.forEach(item => setExpanded(item, true)); });
            $('#coaCollapse').on('click', function () { items.forEach(item => setExpanded(item, false)); });

            $('#coaSearch').on('input', function () {
                const term = this.value.trim().toLocaleLowerCase();
                let matches = 0;

                items.forEach(function (item) {
                    const matchesSearch = !term || item.dataset.search.includes(term);
                    item.classList.toggle('is-filtered', !matchesSearch);
                    if (matchesSearch) matches++;
                });

                if (term) {
                    items.forEach(function (item) {
                        if (item.classList.contains('is-filtered')) return;
                        let parent = item.parentElement.closest('.coa-item');
                        while (parent) {
                            parent.classList.remove('is-filtered');
                            setExpanded(parent, true);
                            parent = parent.parentElement.closest('.coa-item');
                        }
                    });
                    summary.textContent = matches + ' hasil ditemukan';
                } else {
                    summary.textContent = defaultSummary;
                }
            });
        @endif

        function resetForm() {
            form.reset();
            document.getElementById('masterId').value = '';
            document.getElementById('modalTitle').textContent = 'Tambah';
            document.getElementById('submitText').textContent = 'Simpan';
            const password = document.getElementById('masterPassword');
            if (password) {
                password.required = true;
                document.querySelector('.password-required').classList.remove('d-none');
            }
            @if($type === 'pegawai')
                hasLinkedLogin = false;
                removeLoginAccess.checked = false;
                removeLoginWrap.classList.add('d-none');
                form.querySelector('[name="login_status"]').value = 'aktif';
                updateLoginRequirements();
            @endif
        }

        document.getElementById('btnAddMaster').addEventListener('click', function () {
            resetForm();
            masterModal.show();
        });

        document.querySelectorAll('.editMaster').forEach(function (button) {
            button.addEventListener('click', function () {
                const row = JSON.parse(this.dataset.row);
                resetForm();
                document.getElementById('masterId').value = row.id;

                Object.keys(row).forEach(function (key) {
                    const field = form.querySelector('[name="' + key + '"]');
                    if (!field || key === 'roles') return;
                    field.value = row[key] === true ? '1' : (row[key] === false ? '0' : (row[key] ?? ''));
                });

                @if($type === 'pegawai')
                    hasLinkedLogin = Boolean(row.user_id && row.user);
                    loginUsername.value = row.user ? row.user.username : '';
                    form.querySelector('[name="login_status"]').value = row.user ? row.user.status : 'aktif';
                    removeLoginWrap.classList.toggle('d-none', !hasLinkedLogin);
                    updateLoginRequirements();
                @endif

                @if($type === 'users')
                    const role = row.roles && row.roles.length ? row.roles[0].name : '';
                    form.querySelector('[name="role"]').value = role;
                    document.getElementById('masterPassword').required = false;
                    document.querySelector('.password-required').classList.add('d-none');
                @endif

                document.getElementById('modalTitle').textContent = 'Edit';
                document.getElementById('submitText').textContent = 'Update';
                masterModal.show();
            });
        });

        modalElement.addEventListener('hidden.bs.modal', resetForm);
    });
</script>
@endpush
