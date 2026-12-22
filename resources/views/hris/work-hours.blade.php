@extends('layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-1">Jam Kerja</h2>
            <div class="text-muted">Atur hari kerja kantor dan jam operasional mingguan.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('hris.work-hours.save') }}" class="card border-0 shadow-sm">
        @csrf
        @method('PUT')
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Hari</th>
                        <th style="min-width: 180px">Status</th>
                        <th style="min-width: 160px">Jam Mulai</th>
                        <th style="min-width: 160px">Jam Selesai</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($days as $day)
                        <tr>
                            <th>{{ $day->day_name }}</th>
                            <td>
                                <select name="days[{{ $day->day_of_week }}][is_workday]" class="form-select">
                                    <option value="1" @selected(old('days.'.$day->day_of_week.'.is_workday', (int) $day->is_workday) == 1)>Hari kerja</option>
                                    <option value="0" @selected(old('days.'.$day->day_of_week.'.is_workday', (int) $day->is_workday) == 0)>Libur</option>
                                </select>
                            </td>
                            <td>
                                <input type="time" name="days[{{ $day->day_of_week }}][start_time]" class="form-control"
                                    value="{{ old('days.'.$day->day_of_week.'.start_time', $day->start_time ? substr($day->start_time, 0, 5) : '') }}">
                            </td>
                            <td>
                                <input type="time" name="days[{{ $day->day_of_week }}][end_time]" class="form-control"
                                    value="{{ old('days.'.$day->day_of_week.'.end_time', $day->end_time ? substr($day->end_time, 0, 5) : '') }}">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white text-end">
            <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Pengaturan</button>
        </div>
    </form>
@endsection
