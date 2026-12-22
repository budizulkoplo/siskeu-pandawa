<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrisPayroll extends Model
{
    protected $table = 'hris_payrolls';

    protected $fillable = [
        'employee_id',
        'period',
        'attendance_days',
        'leave_days',
        'base_salary',
        'additional_work_allowance',
        'tenure_allowance',
        'communication_allowance',
        'transportation_allowance',
        'meal_allowance',
        'expense_allowance',
        'insurance_allowance',
        'position_allowance',
        'overtime_amount',
        'bonus_amount',
        'reimbursement_amount',
        'loan_deduction',
        'insurance_deduction',
        'zakat_deduction',
        'generated_by',
    ];

    protected $casts = [
        'period' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function grossTotal(): float
    {
        return (float) $this->base_salary
            + (float) $this->communication_allowance
            + (float) $this->meal_allowance
            + (float) $this->expense_allowance
            + (float) $this->bonus_amount
            + (float) $this->reimbursement_amount;
    }

    public function totalDeductions(): float
    {
        return (float) $this->loan_deduction
            + (float) $this->insurance_deduction
            + (float) $this->zakat_deduction;
    }

    public function netTotal(): float
    {
        return $this->grossTotal() - $this->totalDeductions();
    }
}
