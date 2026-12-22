<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\HrisPayroll;
use App\Models\ReimbursementClaim;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReimbursementController extends Controller
{
    private const CATEGORIES = [
        'Transportasi',
        'Konsumsi',
        'Akomodasi',
        'Perlengkapan',
        'Komunikasi',
        'Lainnya',
    ];

    public function index(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = $validated['month'] ?? now()->format('Y-m');
        $payrollMonth = $month.'-01';
        $claims = ReimbursementClaim::with('employee')
            ->whereDate('payroll_month', $payrollMonth)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();
        $summary = $claims->groupBy('employee_id')->map(function ($employeeClaims) {
            return [
                'employee' => $employeeClaims->first()->employee,
                'total' => $employeeClaims->whereIn('status', ['pending', 'approved'])->sum('amount'),
            ];
        });
        $payrollEmployeeIds = HrisPayroll::whereDate('period', $payrollMonth)
            ->pluck('employee_id')
            ->map(fn ($employeeId) => (int) $employeeId)
            ->all();

        return view('reimbursements.index', [
            'claims' => $claims,
            'summary' => $summary,
            'payrollEmployeeIds' => $payrollEmployeeIds,
            'employees' => Employee::where('status', 'aktif')->orderBy('name')->get(),
            'categories' => self::CATEGORIES,
            'month' => $month,
            'payrollMonth' => $payrollMonth,
        ]);
    }

    public function store(Request $request, AuditService $audit)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'expense_date' => ['required', 'date_format:Y-m-d'],
            'payroll_month' => ['required', 'date_format:Y-m'],
            'category' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'purpose' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'receipt_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! Employee::where('status', 'aktif')->whereKey($validated['employee_id'])->exists()) {
            throw ValidationException::withMessages([
                'employee_id' => 'Pilih pegawai yang masih aktif.',
            ]);
        }

        $payrollMonth = $validated['payroll_month'].'-01';
        $claim = DB::transaction(function () use ($validated, $payrollMonth) {
            $claim = ReimbursementClaim::create([
                'employee_id' => $validated['employee_id'],
                'expense_date' => $validated['expense_date'],
                'payroll_month' => $payrollMonth,
                'category' => $validated['category'],
                'purpose' => $validated['purpose'],
                'description' => $validated['description'],
                'amount' => $validated['amount'],
                'receipt_reference' => $validated['receipt_reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'approved',
                'created_by' => auth()->id(),
            ]);
            $claim->update([
                'claim_no' => 'RMB-'.str_replace('-', '', substr($payrollMonth, 0, 7)).'-'.str_pad((string) $claim->id, 6, '0', STR_PAD_LEFT),
            ]);

            $payroll = HrisPayroll::where('employee_id', $claim->employee_id)
                ->whereDate('period', $payrollMonth)
                ->lockForUpdate()
                ->first();
            if ($payroll) {
                $payroll->increment('reimbursement_amount', $claim->amount);
            }

            return $claim;
        });

        $audit->record($claim->load('employee'), 'created', null, $claim->toArray(), 'Reimbursement dicatat untuk periode payroll.');

        return redirect()->route('reimbursements.index', ['month' => $validated['payroll_month']])
            ->with('success', 'Reimbursement berhasil dicatat dan akan dibayarkan melalui payroll.');
    }
}
