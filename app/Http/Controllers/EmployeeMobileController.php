<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\HrisAttendance;
use App\Models\HrisLeaveRequest;
use App\Models\ReimbursementClaim;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class EmployeeMobileController extends Controller
{
    private const REIMBURSEMENT_CATEGORIES = [
        'Transportasi',
        'Konsumsi',
        'Akomodasi',
        'Perlengkapan',
        'Komunikasi',
        'Lainnya',
    ];

    public function login(): View|RedirectResponse
    {
        $employee = Auth::user()?->employee;
        if (Auth::check() && Auth::user()->status === 'aktif' && $employee?->status === 'aktif') {
            return redirect()->route('mobile.dashboard');
        }

        return view('mobile.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string'],
        ]);
        $user = User::query()
            ->where('username', trim($credentials['username']))
            ->where('status', 'aktif')
            ->whereHas('employee', fn ($query) => $query->where('status', 'aktif'))
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau password salah, atau akun belum ditautkan ke pegawai aktif.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('mobile.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('mobile.login')->with('success', 'Anda berhasil keluar.');
    }

    public function dashboard(Request $request): View
    {
        $employee = $this->employee($request);
        $today = now()->toDateString();
        $month = now()->startOfMonth()->toDateString();

        return view('mobile.dashboard', [
            'employee' => $employee,
            'todayAttendance' => HrisAttendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $today)
                ->first(),
            'pendingLeaveCount' => HrisLeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->where('status', 'pending')
                ->count(),
            'monthReimbursementCount' => ReimbursementClaim::query()
                ->where('employee_id', $employee->id)
                ->whereDate('expense_date', '>=', $month)
                ->count(),
        ]);
    }

    public function attendance(Request $request): View
    {
        $employee = $this->employee($request);

        return view('mobile.attendance', [
            'todayAttendance' => HrisAttendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', now()->toDateString())
                ->first(),
            'attendanceHistory' => HrisAttendance::query()
                ->where('employee_id', $employee->id)
                ->orderByDesc('attendance_date')
                ->limit(31)
                ->get(),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $employee = $this->employee($request);
        $today = now()->toDateString();
        if (HrisAttendance::query()->where('employee_id', $employee->id)->whereDate('attendance_date', $today)->exists()) {
            throw ValidationException::withMessages(['attendance' => 'Presensi hari ini sudah tercatat.']);
        }

        HrisAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $today,
            'time_in' => now()->format('H:i:s'),
            'status' => 'present',
            'notes' => 'Presensi mandiri melalui Mobile',
        ]);

        return redirect()->route('mobile.attendance')->with('success', 'Presensi masuk berhasil dicatat.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $employee = $this->employee($request);
        $attendance = HrisAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        if (! $attendance || ! $attendance->time_in) {
            throw ValidationException::withMessages(['attendance' => 'Presensi masuk belum tercatat hari ini.']);
        }
        if ($attendance->time_out) {
            throw ValidationException::withMessages(['attendance' => 'Presensi pulang hari ini sudah tercatat.']);
        }

        $attendance->update(['time_out' => now()->format('H:i:s')]);

        return redirect()->route('mobile.attendance')->with('success', 'Presensi pulang berhasil dicatat.');
    }

    public function leaveRequests(Request $request): View
    {
        $employee = $this->employee($request);

        return view('mobile.leave-requests', [
            'requests' => HrisLeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->latest('start_date')
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function storeLeaveRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'leave_type' => ['required', Rule::in(['izin', 'sakit', 'cuti'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        HrisLeaveRequest::query()->create($validated + [
            'employee_id' => $this->employee($request)->id,
            'status' => 'pending',
        ]);

        return redirect()->route('mobile.leave-requests')->with('success', 'Pengajuan izin berhasil dikirim.');
    }

    public function reimbursements(Request $request): View
    {
        return view('mobile.reimbursements', [
            'categories' => self::REIMBURSEMENT_CATEGORIES,
            'claims' => ReimbursementClaim::query()
                ->where('employee_id', $this->employee($request)->id)
                ->latest('expense_date')
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function reimbursementReceipt(Request $request, ReimbursementClaim $claim)
    {
        abort_unless((int) $claim->employee_id === (int) $this->employee($request)->id, 404);
        abort_unless($claim->receipt_path && Storage::disk('private')->exists($claim->receipt_path), 404);

        return Storage::disk('private')->download($claim->receipt_path, basename($claim->receipt_path));
    }

    public function storeReimbursement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date_format:Y-m-d'],
            'payroll_month' => ['required', 'date_format:Y-m'],
            'category' => ['required', 'string', Rule::in(self::REIMBURSEMENT_CATEGORIES)],
            'purpose' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'receipt_reference' => ['nullable', 'string', 'max:120'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $employee = $this->employee($request);
        $payrollMonth = Carbon::createFromFormat('Y-m', $validated['payroll_month'])->startOfMonth()->toDateString();

        $receiptPath = null;
        try {
            $claim = DB::transaction(function () use ($validated, $employee, $payrollMonth, $request, &$receiptPath) {
                $receiptPath = $request->file('receipt')->store('reimbursements/receipts', 'private');
                if (! $receiptPath) {
                    throw new RuntimeException('Bukti nota gagal disimpan.');
                }

                $claim = ReimbursementClaim::query()->create([
                    'employee_id' => $employee->id,
                    'expense_date' => $validated['expense_date'],
                    'payroll_month' => $payrollMonth,
                    'category' => $validated['category'],
                    'purpose' => $validated['purpose'],
                    'description' => $validated['description'],
                    'amount' => $validated['amount'],
                    'receipt_reference' => $validated['receipt_reference'] ?? null,
                    'receipt_path' => $receiptPath,
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'pending',
                    'created_by' => $request->user()->id,
                ]);
                $claim->update([
                    'claim_no' => 'RMB-'.str_replace('-', '', substr($payrollMonth, 0, 7)).'-'.str_pad((string) $claim->id, 6, '0', STR_PAD_LEFT),
                ]);

                return $claim;
            });
        } catch (Throwable $exception) {
            if (is_string($receiptPath) && $receiptPath !== '') {
                Storage::disk('private')->delete($receiptPath);
            }

            throw $exception;
        }

        return redirect()->route('mobile.reimbursements')
            ->with('success', "Pengajuan reimbursement {$claim->claim_no} berhasil dikirim untuk ditinjau.");
    }

    private function employee(Request $request): Employee
    {
        return $request->attributes->get('mobileEmployee');
    }
}
