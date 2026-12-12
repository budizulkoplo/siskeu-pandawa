@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <h2 class="mb-1">Config System</h2>
        <p class="text-muted mb-0">Atur identitas perusahaan yang digunakan pada aplikasi dan seluruh cetakan.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('settings.company.update') }}">
                @csrf

                <h5 class="mb-3">Identitas Perusahaan</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nama_perusahaan" class="form-label">Nama Perusahaan *</label>
                        <input id="nama_perusahaan" name="nama_perusahaan" class="form-control"
                               value="{{ old('nama_perusahaan', $setting->nama_perusahaan) }}" required>
                        @error('nama_perusahaan')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="telepon" class="form-label">Telepon</label>
                        <input id="telepon" name="telepon" class="form-control"
                               value="{{ old('telepon', $setting->telepon) }}">
                        @error('telepon')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 mb-3">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea id="alamat" name="alamat" class="form-control" rows="3">{{ old('alamat', $setting->alamat) }}</textarea>
                        @error('alamat')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="path_logo" class="form-label">Path Logo</label>
                        <input id="path_logo" name="path_logo" class="form-control"
                               value="{{ old('path_logo', $setting->path_logo) }}" placeholder="logopt/logo.png">
                        @error('path_logo')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="npwp" class="form-label">NPWP</label>
                        <input id="npwp" name="npwp" class="form-control"
                               value="{{ old('npwp', $setting->npwp) }}">
                        @error('npwp')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>

                <hr>
                <h5 class="mb-3">Rekening Perusahaan</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="bank_name" class="form-label">Nama Bank</label>
                        <input id="bank_name" name="bank_name" class="form-control"
                               value="{{ old('bank_name', $setting->bank_name) }}">
                        @error('bank_name')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="bank_account" class="form-label">Nomor Rekening</label>
                        <input id="bank_account" name="bank_account" class="form-control"
                               value="{{ old('bank_account', $setting->bank_account) }}">
                        @error('bank_account')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="bank_account_name" class="form-label">Atas Nama</label>
                        <input id="bank_account_name" name="bank_account_name" class="form-control"
                               value="{{ old('bank_account_name', $setting->bank_account_name) }}">
                        @error('bank_account_name')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>

                <hr>
                <h5 class="mb-3">Penanggung Jawab Cetakan</h5>
                <div class="col-md-6 mb-3 px-0">
                    <label for="nama_direktur" class="form-label">Nama Direktur</label>
                    <input id="nama_direktur" name="nama_direktur" class="form-control"
                           value="{{ old('nama_direktur', $setting->nama_direktur) }}">
                    @error('nama_direktur')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Simpan Pengaturan
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

