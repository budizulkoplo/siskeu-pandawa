<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HrisSalaryMaster extends Model
{
    use SoftDeletes;

    protected $table = 'hris_salary_masters';

    protected $fillable = [
        'employee_id',
        'effective_date',
        'base_salary',
        'additional_work_allowance',
        'tenure_allowance',
        'communication_allowance',
        'transportation_allowance',
        'meal_allowance',
        'expense_allowance',
        'insurance_allowance',
        'position_allowance',
        'insurance_deduction',
        'verified',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'verified' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }
}
