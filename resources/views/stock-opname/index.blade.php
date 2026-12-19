@extends('layouts.app')

@section('content')
<div class="mb-3"><h2 class="mb-1">Stok Opname</h2><div class="text-muted">Pilih periode, mulai opname per gudang, lalu catat jumlah fisik barang.</div></div>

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

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h5 class="mb-1">Mulai Stok Opname</h5>
            <p class="text-muted small">Periode: {{ \Carbon\Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y') }}</p>
            @if($availableLocations->isNotEmpty())
                <form method="POST" action="{{ route('stock-opname.store') }}" class="d-grid gap-2">
                    @csrf<input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="year" value="{{ $year }}">
                    <select name="location_id" class="form-select" required aria-label="Pilih gudang">
                        <option value="">Pilih gudang</option>
                        @foreach($availableLocations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
                    </select>
                    <button class="btn btn-primary justify-self-start"><i class="bi bi-play-fill"></i> Mulai Opname</button>
                </form>
            @else
                <div class="alert alert-light border mb-0">Semua gudang aktif sudah memiliki opname untuk periode ini.</div>
            @endif
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm"><div class="card-body p-0">
            <div class="px-3 pt-3"><h5 class="mb-1">Daftar Gudang Opname</h5><p class="text-muted small">{{ \Carbon\Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y') }}</p></div>
            <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
                <thead><tr><th class="ps-3">Gudang</th><th>Periode Opname</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($opnames as $opname)
                    <tr>
                        <td class="ps-3">{{ $opname->location->name }}</td>
                        <td>{{ $opname->opname_date->locale('id')->translatedFormat('F Y') }}</td>
                        <td><span class="badge {{ $opname->status === 'closed' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $opname->status === 'closed' ? 'Selesai' : 'Berjalan' }}</span></td>
                        <td class="text-end pe-3"><a class="btn btn-sm btn-outline-primary" href="{{ route('stock-opname.show', $opname) }}">Pilih Gudang</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada opname untuk periode ini.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div></div>
    </div>
</div>
@endsection
