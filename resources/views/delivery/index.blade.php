@extends('layouts.app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h2 class="mb-1">Surat Jalan / Konsinyasi</h2>
        <div class="text-muted">Kelola pengiriman barang dan stok konsinyasi.</div>
    </div>
    <a href="{{ route('reports.stock') }}" class="btn btn-primary"><i class="bi bi-truck"></i> Buat Konsinyasi</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table id="deliveryTable" class="table table-hover align-middle mb-0" style="min-width: 1050px">
            <thead class="table-light">
                <tr>
                    <th>Nomor</th>
                    <th>Referensi</th>
                    <th>Customer</th>
                    <th>Gudang Asal</th>
                    <th>Gudang Tujuan</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td class="fw-semibold">{{ $order->delivery_no }}</td>
                        <td>{{ $order->invoice->invoice_no ?? ($order->isConsignment() ? 'Saldo awal' : '-') }}</td>
                        <td>{{ $order->customer->name }}</td>
                        <td>{{ $order->sourceLocation?->name ?: ($order->isConsignment() ? 'Saldo awal' : '-') }}</td>
                        <td>{{ $order->destinationLocation?->name ?: $order->customer->location?->name ?: '-' }}</td>
                        <td data-order="{{ $order->delivery_date->format('Y-m-d') }}">{{ $order->delivery_date->format('d/m/Y') }}</td>
                        <td>
                            <span class="badge {{ $order->status === 'sent' ? 'text-bg-success' : ($order->status === 'cancelled' ? 'text-bg-danger' : 'text-bg-secondary') }}">
                                {{ $order->status === 'sent' ? 'Aktif' : ($order->status === 'cancelled' ? 'Dibatalkan' : ucfirst($order->status)) }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('delivery.show', $order) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                @if($order->status !== 'cancelled')
                                    <a href="{{ route('delivery.edit', $order) }}" class="btn btn-sm btn-warning">Edit</a>
                                @endif
                                <a href="{{ route('delivery.print', $order) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="Cetak surat jalan" aria-label="Cetak surat jalan">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#deliveryTable').DataTable({
            responsive: true,
            autoWidth: false,
            pageLength: 50,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            order: [[5, 'desc']],
            language: {
                emptyTable: 'Belum ada data surat jalan.',
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                zeroRecords: 'Data tidak ditemukan',
                paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' }
            },
            columnDefs: [{ targets: -1, orderable: false, searchable: false }]
        });
    });
</script>
@endpush
