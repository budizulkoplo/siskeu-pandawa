@extends('mobile.layout')

@section('title', 'Presensi | Pandawa Mobile')

@section('content')
    <header class="mobile-heading"><h1>Presensi</h1><p>Catat waktu masuk dan pulang kerja Anda.</p></header>
    <section class="mobile-card">
        <h2>Presensi hari ini · {{ now()->locale('id')->translatedFormat('d F Y') }}</h2>
        @if(!$todayAttendance)
            <form method="POST" action="{{ route('mobile.attendance.check-in') }}">@csrf<button class="mobile-button block" type="submit">Catat presensi masuk</button></form>
        @else
            <div class="mobile-row"><div class="mobile-row-copy"><strong>Waktu masuk</strong><small>{{ $todayAttendance->time_in ? substr($todayAttendance->time_in, 0, 5) : '—' }}</small></div><span class="mobile-pill">Masuk</span></div>
            @if($todayAttendance->time_out)
                <div class="mobile-row"><div class="mobile-row-copy"><strong>Waktu pulang</strong><small>{{ substr($todayAttendance->time_out, 0, 5) }}</small></div><span class="mobile-pill">Selesai</span></div>
            @else
                <form method="POST" action="{{ route('mobile.attendance.check-out') }}" style="margin-top:14px">@csrf<button class="mobile-button block" type="submit">Catat presensi pulang</button></form>
            @endif
        @endif
    </section>
    <section class="mobile-card">
        <h2>Riwayat presensi</h2>
        @forelse($attendanceHistory as $attendance)
            <div class="mobile-row">
                <div class="mobile-row-copy"><strong>{{ $attendance->attendance_date->locale('id')->translatedFormat('l, d M Y') }}</strong><small>Masuk {{ $attendance->time_in ? substr($attendance->time_in, 0, 5) : '—' }} · Pulang {{ $attendance->time_out ? substr($attendance->time_out, 0, 5) : '—' }}</small></div>
                <span class="mobile-pill">{{ ucfirst($attendance->status) }}</span>
            </div>
        @empty
            <div class="mobile-empty">Belum ada riwayat presensi.</div>
        @endforelse
    </section>
@endsection
