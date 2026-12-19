@extends('layouts.app')

@section('content')
<style>
    @media print {
        .no-print, .app-sidebar, .app-header, .app-footer { display: none !important; }
        .app-main { margin: 0 !important; padding: 0 !important; }
        .delivery-sheet { border: 0 !important; box-shadow: none !important; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div><h2 class="mb-0">{{ $order->delivery_no }}</h2><div class="text-muted">{{ $order->isConsignment() ? 'Konsinyasi' : 'Surat Jalan' }}</div></div>
    <div class="d-flex gap-2">
        @if($order->status !== 'cancelled')
            <a href="{{ route('delivery.edit', $order) }}" class="btn btn-outline-primary">Edit</a>
            @if($order->isConsignment())
                <form method="POST" action="{{ route('delivery.cancel', $order) }}" onsubmit="return confirm('Batalkan konsinyasi ini? Stok gudang tujuan akan dikurangi sebesar jumlah transaksi.');">@csrf @method('PATCH')<button class="btn btn-outline-danger">Batalkan</button></form>
            @endif
        @endif
        <button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</button>
    </div>
</div>
@if($order->status === 'cancelled')<div class="alert alert-danger no-print">Konsinyasi ini sudah dibatalkan.</div>@endif

<div class="card border-0 shadow-sm delivery-sheet">
    <div class="card-body">
        <div class="text-center border-bottom pb-3 mb-4">
            @if($setting?->path_logo)
                <img src="{{ asset($setting->path_logo) }}" alt="Logo perusahaan" style="max-height:70px;max-width:180px" class="mb-2">
            @endif
            <h4 class="mb-1">{{ $setting?->nama_perusahaan ?: 'PT Pandawa' }}</h4>
            <div>{{ $setting?->alamat }}</div>
            <div>{{ $setting?->telepon }}</div>
            <h5 class="mt-3 mb-0">{{ $order->isConsignment() ? 'KONSINYASI' : 'SURAT JALAN' }} {{ $order->delivery_no }}</h5>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <strong>Customer</strong><br>
                {{ $order->customer->name }}<br>
                {{ $order->shipping_address }}<br>
                <strong>Asal:</strong> {{ $order->sourceLocation?->name ?: ($order->invoice_id === null ? 'Saldo awal' : '-') }}<br>
                <strong>Tujuan:</strong> {{ $order->destinationLocation?->name ?: '-' }}
            </div>
            <div class="col-md-6 text-md-end">
                <strong>Invoice:</strong> {{ $order->invoice?->invoice_no ?: '-' }}<br>
                <strong>Tanggal:</strong> {{ $order->delivery_date->format('d/m/Y') }}<br>
                <strong>Penerima:</strong> {{ $order->recipient_name }}
            </div>
        </div>

        <table class="table table-bordered">
            <thead><tr><th>No</th><th>Barang</th><th>Batch / Lot</th><th>Qty</th><th>Satuan</th><th>Catatan</th></tr></thead>
            <tbody>
                @foreach($order->items as $no => $item)
                    <tr>
                        <td>{{ $no + 1 }}</td>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->batch ?: '-' }}</td>
                        <td>{{ format_quantity($item->quantity) }}</td>
                        <td>{{ $item->unit }}</td>
                        <td>{{ $item->notes ?: '-' }}</td>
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
@if($autoPrint)
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif
@endsection
