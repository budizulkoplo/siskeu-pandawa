<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReimbursementClaim extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'claim_no',
        'employee_id',
        'expense_date',
        'payroll_month',
        'category',
        'purpose',
        'description',
        'amount',
        'receipt_reference',
        'receipt_path',
        'notes',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'paid_by',
        'paid_at',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'payroll_month' => 'date',
        'amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function paidBy()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
