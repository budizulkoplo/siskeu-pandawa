<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\HrisAttendance;
use App\Models\HrisBonus;
use App\Models\HrisLeaveRequest;
use App\Models\HrisPayroll;
use App\Models\HrisSalaryMaster;
use App\Models\HrisWorkDay;
use App\Models\ReimbursementClaim;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HrisController extends Controller
{
    private const SALARY_FIELDS = [
        'base_salary',
        'communication_allowance',
        'meal_allowance',
        'expense_allowance',
        'insurance_deduction',
    ];

    private const PAYROLL_FIELDS = [
        'base_salary',
        'communication_allowance',
        'meal_allowance',
        'expense_allowance',
        'bonus_amount',
        'reimbursement_amount',
        'loan_deduction',
        'insurance_deduction',
        'zakat_deduction',
    ];

    public function workHours()
    {
        return view('hris.work-hours', [
            'days' => HrisWorkDay::orderBy('day_of_week')->get(),
        ]);
    }

    public function saveWorkHours(Request $request)
    {
        $validated = $request->validate([
            'days' => ['required', 'array', 'size:7'],
            'days.*.is_workday' => ['required', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
        ]);
        $dayKeys = array_map('intval', array_keys($validated['days']));
        sort($dayKeys);
        if ($dayKeys !== range(0, 6)) {
            throw ValidationException::withMessages([
                'days' => 'Pastikan pengaturan untuk seluruh hari tersedia.',
            ]);
        }

        foreach (range(0, 6) as $dayOfWeek) {
            $day = $validated['days'][$dayOfWeek] ?? null;
            if (! $day) {
                throw ValidationException::withMessages([
                    'days' => 'Pastikan pengaturan untuk seluruh hari tersedia.',
                ]);
            }

            $startTime = $day['start_time'] ?? null;
            $endTime = $day['end_time'] ?? null;
            if ((bool) $day['is_workday'] && (! $startTime || ! $endTime)) {
                throw ValidationException::withMessages([
                    "days.{$dayOfWeek}.start_time" => 'Jam mulai dan jam selesai wajib diisi untuk hari kerja.',
                ]);
            }

            if ((bool) $day['is_workday'] && $endTime <= $startTime) {
                throw ValidationException::withMessages([
                    "days.{$dayOfWeek}.end_time" => 'Jam selesai harus setelah jam mulai.',
                ]);
            }
        }

        DB::transaction(function () use ($validated) {
            foreach ($validated['days'] as $dayOfWeek => $day) {
                HrisWorkDay::where('day_of_week', $dayOfWeek)->firstOrFail()->update([
                    'is_workday' => (bool) $day['is_workday'],
                    'start_time' => $day['is_workday'] ? ($day['start_time'] ?? null) : null,
                    'end_time' => $day['is_workday'] ? ($day['end_time'] ?? null) : null,
                ]);
            }
        });

        return back()->with('success', 'Pengaturan jam kerja berhasil disimpan.');
    }

    public function attendance(Request $request)
    {
        $period = $this->validatedPeriod($request);
        $start = $period->copy()->startOfMonth();
        $end = $period->copy()->endOfMonth();

        return view('hris.attendance', [
            'period' => $period,
            'employees' => $this->activeEmployees()->get(),
            'rows' => HrisAttendance::with('employee')
                ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
                ->orderByDesc('attendance_date')
                ->orderBy('employee_id')
                ->get(),
            'editAttendance' => $request->filled('edit')
                ? HrisAttendance::findOrFail($request->integer('edit'))
                : null,
        ]);
    }

    public function saveAttendance(Request $request)
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:hris_attendances,id'],
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date'],
            'time_in' => ['nullable', 'date_format:H:i'],
            'time_out' => ['nullable', 'date_format:H:i'],
            'status' => ['required', 'in:present,absent,sick,leave'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->ensureActiveEmployee((int) $validated['employee_id']);

        $duplicate = HrisAttendance::where('employee_id', $validated['employee_id'])
            ->whereDate('attendance_date', $validated['attendance_date'])
            ->when($request->filled('id'), fn ($query) => $query->where('id', '!=', $validated['id']))
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Absensi pegawai untuk tanggal tersebut sudah tercatat.',
            ]);
        }

        $attendance = $request->filled('id')
            ? HrisAttendance::findOrFail($validated['id'])
            : new HrisAttendance();
        $attendance->fill(collect($validated)->except('id')->all());
        $attendance->save();

        return redirect()->route('hris.attendance', [
            'month' => Carbon::parse($validated['attendance_date'])->format('Y-m'),
        ])->with('success', 'Data absensi berhasil disimpan.');
    }

    public function deleteAttendance(HrisAttendance $attendance)
    {
        $attendance->delete();

        return back()->with('success', 'Data absensi berhasil dihapus.');
    }

    public function leaveRequests(Request $request)
    {
        $period = $this->validatedPeriod($request);

        return view('hris.leave-requests', [
            'period' => $period,
            'employees' => $this->activeEmployees()->get(),
            'rows' => HrisLeaveRequest::with('employee')
                ->whereDate('start_date', '<=', $period->copy()->endOfMonth())
                ->whereDate('end_date', '>=', $period->copy()->startOfMonth())
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function storeLeaveRequest(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'leave_type' => ['required', 'in:izin,sakit,cuti'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $this->ensureActiveEmployee((int) $validated['employee_id']);

        HrisLeaveRequest::create($validated);

        return redirect()->route('hris.leave-requests', [
            'month' => Carbon::parse($validated['start_date'])->format('Y-m'),
        ])->with('success', 'Pengajuan izin berhasil dicatat.');
    }

    public function updateLeaveStatus(Request $request, HrisLeaveRequest $leaveRequest)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected'],
        ]);
        $leaveRequest->update([
            'status' => $validated['status'],
            'reviewed_by' => $validated['status'] === 'pending' ? null : $request->user()->id,
            'reviewed_at' => $validated['status'] === 'pending' ? null : now(),
        ]);

        return back()->with('success', 'Status pengajuan izin berhasil diperbarui.');
    }

    public function deleteLeaveRequest(HrisLeaveRequest $leaveRequest)
    {
        $leaveRequest->delete();

        return back()->with('success', 'Pengajuan izin berhasil dihapus.');
    }

    public function salaryMaster(Request $request)
    {
        return view('hris.salary-master', [
            'employees' => $this->activeEmployees()->get(),
            'rows' => HrisSalaryMaster::with('employee')->orderByDesc('effective_date')->orderBy('employee_id')->get(),
            'editSalary' => $request->filled('edit')
                ? HrisSalaryMaster::findOrFail($request->integer('edit'))
                : null,
        ]);
    }

    public function saveSalaryMaster(Request $request)
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:hris_salary_masters,id'],
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'effective_date' => ['required', 'date'],
            'verified' => ['nullable', 'boolean'],
        ] + array_fill_keys(self::SALARY_FIELDS, ['required', 'numeric', 'min:0']));
        $this->ensureActiveEmployee((int) $validated['employee_id']);
        $validated['verified'] = $request->boolean('verified');

        $salary = $request->filled('id')
            ? HrisSalaryMaster::findOrFail($validated['id'])
            : new HrisSalaryMaster();
        $salary->fill(collect($validated)->except('id')->all());
        $salary->save();

        return back()->with('success', 'Master gaji berhasil disimpan.');
    }

    public function deleteSalaryMaster(HrisSalaryMaster $salaryMaster)
    {
        $salaryMaster->delete();

        return back()->with('success', 'Data master gaji berhasil dihapus.');
    }

    public function bonuses(Request $request)
    {
        $period = $this->validatedPeriod($request);

        return view('hris.bonuses', [
            'period' => $period,
            'employees' => $this->activeEmployees()->get(),
            'rows' => HrisBonus::with('employee')
                ->whereDate('period', $period->toDateString())
                ->orderBy('employee_id')
                ->get(),
            'editBonus' => $request->filled('edit')
                ? HrisBonus::findOrFail($request->integer('edit'))
                : null,
        ]);
    }

    public function saveBonus(Request $request)
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:hris_bonuses,id'],
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'period' => ['required', 'date_format:Y-m'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);
        $this->ensureActiveEmployee((int) $validated['employee_id']);
        $validated['period'] = Carbon::createFromFormat('Y-m', $validated['period'])->startOfMonth()->toDateString();

        $bonus = $request->filled('id')
            ? HrisBonus::findOrFail($validated['id'])
            : new HrisBonus();
        $bonus->fill(collect($validated)->except('id')->all());
        if (! $bonus->exists) {
            $bonus->created_by = $request->user()->id;
        }
        $bonus->save();

        return redirect()->route('hris.bonuses', [
            'month' => Carbon::parse($validated['period'])->format('Y-m'),
        ])->with('success', 'Bonus berhasil disimpan.');
    }

    public function deleteBonus(HrisBonus $bonus)
    {
        $bonus->delete();

        return back()->with('success', 'Bonus berhasil dihapus.');
    }

    public function payroll(Request $request)
    {
        $period = $this->validatedPeriod($request);

        return view('hris.payroll', [
            'period' => $period,
            'rows' => HrisPayroll::with('employee')
                ->whereDate('period', $period->toDateString())
                ->orderBy('employee_id')
                ->get(),
        ]);
    }

    public function generatePayroll(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);
        $period = Carbon::createFromFormat('Y-m', $validated['month'])->startOfMonth();
        $periodEnd = $period->copy()->endOfMonth();
        $workDays = HrisWorkDay::where('is_workday', true)->pluck('day_of_week')->map(fn ($day) => (int) $day)->all();
        $created = 0;
        $missingSalary = 0;
        $alreadyGenerated = 0;

        DB::transaction(function () use ($period, $periodEnd, $workDays, &$created, &$missingSalary, &$alreadyGenerated, $request) {
            $employees = $this->activeEmployees()->get();
            $employeeIds = $employees->pluck('id');
            $bonusAmounts = HrisBonus::whereDate('period', $period->toDateString())
                ->whereIn('employee_id', $employeeIds)
                ->select('employee_id')
                ->selectRaw('SUM(amount) as total')
                ->groupBy('employee_id')
                ->pluck('total', 'employee_id');
            $reimbursementAmounts = ReimbursementClaim::whereDate('payroll_month', $period->toDateString())
                ->where('status', 'approved')
                ->whereIn('employee_id', $employeeIds)
                ->select('employee_id')
                ->selectRaw('SUM(amount) as total')
                ->groupBy('employee_id')
                ->pluck('total', 'employee_id');

            foreach ($employees as $employee) {
                $existing = HrisPayroll::where('employee_id', $employee->id)
                    ->whereDate('period', $period->toDateString())
                    ->first();
                if ($existing) {
                    $alreadyGenerated++;
                    continue;
                }

                $salary = HrisSalaryMaster::where('employee_id', $employee->id)
                    ->whereDate('effective_date', '<=', $periodEnd->toDateString())
                    ->orderByDesc('effective_date')
                    ->orderByDesc('id')
                    ->first();
                if (! $salary || ! $salary->verified) {
                    $missingSalary++;
                    continue;
                }

                $attendanceDays = HrisAttendance::where('employee_id', $employee->id)
                    ->where('status', 'present')
                    ->whereBetween('attendance_date', [$period->toDateString(), $periodEnd->toDateString()])
                    ->count();

                HrisPayroll::create([
                    'employee_id' => $employee->id,
                    'period' => $period->toDateString(),
                    'attendance_days' => $attendanceDays,
                    'leave_days' => $this->approvedLeaveDays($employee->id, $period, $periodEnd, $workDays),
                    'base_salary' => $salary->base_salary,
                    'communication_allowance' => $salary->communication_allowance,
                    'meal_allowance' => $salary->meal_allowance,
                    'expense_allowance' => $salary->expense_allowance,
                    'insurance_deduction' => $salary->insurance_deduction,
                    'bonus_amount' => $bonusAmounts->get($employee->id, 0),
                    'reimbursement_amount' => $reimbursementAmounts->get($employee->id, 0),
                    'generated_by' => $request->user()->id,
                ]);
                $created++;
            }
        });

        $message = "{$created} data payroll berhasil dibuat.";
        if ($missingSalary) {
            $message .= " {$missingSalary} pegawai dilewati karena belum memiliki Master Gaji terverifikasi yang berlaku.";
        }
        if ($alreadyGenerated) {
            $message .= " {$alreadyGenerated} data yang sudah ada tidak diubah.";
        }
        if ($created === 0 && $missingSalary === 0 && $alreadyGenerated === 0) {
            $message = 'Tidak ada pegawai aktif untuk dibuatkan payroll.';
        }

        return redirect()->route('hris.payroll', ['month' => $validated['month']])
            ->with('success', $message);
    }

    public function updatePayroll(Request $request, HrisPayroll $payroll)
    {
        $validated = $request->validate(array_fill_keys(self::PAYROLL_FIELDS, ['required', 'numeric', 'min:0']));
        $payroll->update($validated);

        return back()->with('success', 'Komponen payroll berhasil diperbarui.');
    }

    public function payrollSlip(HrisPayroll $payroll)
    {
        return view('hris.payroll-slip', [
            'payroll' => $payroll->load('employee'),
        ]);
    }

    private function activeEmployees()
    {
        return Employee::where('status', 'aktif')->orderBy('name');
    }

    private function ensureActiveEmployee(int $employeeId): void
    {
        if (! Employee::where('status', 'aktif')->whereKey($employeeId)->exists()) {
            throw ValidationException::withMessages([
                'employee_id' => 'Pegawai yang dipilih tidak aktif atau tidak tersedia.',
            ]);
        }
    }

    private function validatedPeriod(Request $request): Carbon
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        return Carbon::createFromFormat('Y-m', $validated['month'] ?? now()->format('Y-m'))->startOfMonth();
    }

    private function approvedLeaveDays(int $employeeId, Carbon $periodStart, Carbon $periodEnd, array $workDays): int
    {
        $requests = HrisLeaveRequest::where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $periodEnd->toDateString())
            ->whereDate('end_date', '>=', $periodStart->toDateString())
            ->get();
        $dates = [];

        foreach ($requests as $leave) {
            $date = Carbon::parse($leave->start_date)->max($periodStart)->startOfDay();
            $lastDate = Carbon::parse($leave->end_date)->min($periodEnd)->startOfDay();
            while ($date->lte($lastDate)) {
                if (in_array($date->dayOfWeek, $workDays, true)) {
                    $dates[$date->toDateString()] = true;
                }
                $date->addDay();
            }
        }

        return count($dates);
    }
}
