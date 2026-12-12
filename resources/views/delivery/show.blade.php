@extends('layouts.app')

@section('content')
<style>
    @media print {
        .no-print, .app-sidebar, .app-header, .app-footer { display: none !important; }
        .app-main { margin: 0 !important; padding: 0 !important; }
        .delivery-sheet { border: 0 !important; box-shadow: none !important; }
    }
</style>

<div class="d-flex justify-content-between mb-3 no-print">
    <h2>{{ $order->delivery_no }}</h2>
    <button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</button>
</div>

<div class="card border-0 shadow-sm delivery-sheet">
    <div class="card-body">
        <div class="text-center border-bottom pb-3 mb-4">
            @if($setting?->path_logo)
                <img src="{{ asset($setting->path_logo) }}" alt="Logo perusahaan" style="max-height:70px;max-width:180px" class="mb-2">
            @endif
            <h4 class="mb-1">{{ $setting?->nama_perusahaan ?: 'PT Pandawa' }}</h4>
            <div>{{ $setting?->alamat }}</div>
            <div>{{ $setting?->telepon }}</div>
            <h5 class="mt-3 mb-0">SURAT JALAN {{ $order->delivery_no }}</h5>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <strong>Customer</strong><br>
                {{ $order->customer->name }}<br>
                {{ $order->shipping_address }}<br>
                <strong>Asal:</strong> {{ $order->sourceLocation?->name ?: '-' }}<br>
                <strong>Tujuan:</strong> {{ $order->destinationLocation?->name ?: '-' }}
            </div>
            <div class="col-md-6 text-md-end">
                <strong>Invoice:</strong> {{ $order->invoice?->invoice_no ?: '-' }}<br>
                <strong>Tanggal:</strong> {{ $order->delivery_date->format('d/m/Y') }}<br>
                <strong>Penerima:</strong> {{ $order->recipient_name }}
            </div>
        </div>

        <table class="table table-bordered">
            <thead><tr><th>No</th><th>Barang</th><th>Qty</th><th>Satuan</th></tr></thead>
            <tbody>
                @foreach($order->items as $no => $item)
                    <tr>
                        <td>{{ $no + 1 }}</td>
                        <td>{{ $item->description }}</td>
                        <td>{{ number_format($item->quantity, 3, ',', '.') }}</td>
                        <td>{{ $item->unit }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="row mt-5">
            <div class="col text-center">Pengirim<div style="height:60px"></div>(________________)</div>
            <div class="col text-center">Penerima<div style="height:60px"></div>{{ $order->recipient_name }}</div>
            <div class="col text-center">
                Menyetujui
                <div style="height:60px"></div>
                @if($setting?->nama_direktur)<strong>{{ $setting->nama_direktur }}</strong><br>@endif
                Direktur
            </div>
        </div>
    </div>
</div>
@endsection
