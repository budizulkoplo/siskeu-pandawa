@extends('mobile.layout')

@section('title', 'Perizinan | Pandawa Mobile')

@section('content')
    <header class="mobile-heading"><h1>Perizinan</h1><p>Ajukan izin, sakit, atau cuti dan pantau statusnya.</p></header>
    <section class="mobile-card">
        <h2>Buat pengajuan</h2>
        <form method="POST" action="{{ route('mobile.leave-requests.store') }}">
            @csrf
            <div class="mobile-form-group"><label for="leaveType">Jenis pengajuan</label><select id="leaveType" class="mobile-input" name="leave_type" required><option value="">Pilih jenis</option><option value="izin" @selected(old('leave_type') === 'izin')>Izin</option><option value="sakit" @selected(old('leave_type') === 'sakit')>Sakit</option><option value="cuti" @selected(old('leave_type') === 'cuti')>Cuti</option></select></div>
            <div class="mobile-meta">
                <div class="mobile-form-group"><label for="startDate">Tanggal mulai</label><input id="startDate" class="mobile-input" type="date" name="start_date" value="{{ old('start_date') }}" required></div>
                <div class="mobile-form-group"><label for="endDate">Tanggal selesai</label><input id="endDate" class="mobile-input" type="date" name="end_date" value="{{ old('end_date') }}" required></div>
            </div>
            <div class="mobile-form-group"><label for="reason">Alasan</label><textarea id="reason" class="mobile-input" name="reason" maxlength="2000" required>{{ old('reason') }}</textarea></div>
            <button class="mobile-button block" type="submit">Kirim pengajuan</button>
        </form>
    </section>
    <section class="mobile-card">
        <h2>Riwayat pengajuan</h2>
        @forelse($requests as $leaveRequest)
            @php($leaveLabels = ['izin' => 'Izin', 'sakit' => 'Sakit', 'cuti' => 'Cuti'])
            <div class="mobile-row">
                <div class="mobile-row-copy"><strong>{{ $leaveLabels[$leaveRequest->leave_type] ?? ucfirst($leaveRequest->leave_type) }} · {{ $leaveRequest->start_date->format('d/m/Y') }}@if($leaveRequest->end_date->toDateString() !== $leaveRequest->start_date->toDateString()) – {{ $leaveRequest->end_date->format('d/m/Y') }}@endif</strong><small>{{ $leaveRequest->reason }}</small></div>
                <span class="mobile-pill {{ $leaveRequest->status === 'pending' ? 'pending' : ($leaveRequest->status === 'rejected' ? 'rejected' : 'approved') }}">{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$leaveRequest->status] ?? ucfirst($leaveRequest->status) }}</span>
            </div>
        @empty
            <div class="mobile-empty">Belum ada pengajuan perizinan.</div>
        @endforelse
        @if($requests->hasPages())<div class="mobile-pagination">{{ $requests->links() }}</div>@endif
    </section>
@endsection
