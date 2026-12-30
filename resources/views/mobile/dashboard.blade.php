@extends('mobile.layout')

@section('title', 'Beranda | Pandawa Mobile')

@section('content')
    <header class="mobile-hero">
        <small>{{ $employee->employee_no }} · {{ $employee->position ?: 'Pegawai' }}</small>
        <h1>Halo, {{ $employee->name }}</h1>
        <p>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
        <div class="mobile-hero-status">
            <span>Presensi hari ini</span>
            <strong>{{ $todayAttendance?->time_in ? substr($todayAttendance->time_in, 0, 5) : 'Belum masuk' }}</strong>
        </div>
    </header>

    <nav class="mobile-shortcuts" aria-label="Menu cepat">
        <a class="mobile-shortcut" href="{{ route('mobile.attendance') }}"><span>✓</span><strong>Presensi</strong></a>
        <a class="mobile-shortcut" href="{{ route('mobile.leave-requests') }}"><span>▣</span><strong>Ajukan izin</strong></a>
        <a class="mobile-shortcut" href="{{ route('mobile.reimbursements') }}"><span>Rp</span><strong>Reimbursement</strong></a>
    </nav>

    <section class="mobile-stats">
        <div class="mobile-stat"><small>Izin menunggu</small><strong>{{ $pendingLeaveCount }} pengajuan</strong></div>
        <div class="mobile-stat"><small>Reimbursement bulan ini</small><strong>{{ $monthReimbursementCount }} klaim</strong></div>
    </section>

    <section class="mobile-card">
        <h2>Status presensi hari ini</h2>
        @if($todayAttendance)
            <div class="mobile-row"><div class="mobile-row-copy"><strong>Masuk</strong><small>{{ $todayAttendance->time_in ? substr($todayAttendance->time_in, 0, 5) : '—' }}</small></div></div>
            <div class="mobile-row"><div class="mobile-row-copy"><strong>Pulang</strong><small>{{ $todayAttendance->time_out ? substr($todayAttendance->time_out, 0, 5) : 'Belum tercatat' }}</small></div></div>
        @else
            <div class="mobile-empty">Presensi masuk Anda belum tercatat hari ini.</div>
        @endif
    </section>
@endsection
