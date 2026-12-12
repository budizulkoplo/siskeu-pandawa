<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashTransaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'transaction_no',
        'transaction_date',
        'transaction_name',
        'direction',
        'payment_method',
        'due_date',
        'attachment_path',
        'coa_id',
        'erp_code_id',
        'financial_account_id',
        'amount',
        'description',
        'reference_type',
        'reference_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class);
    }

    public function erpCode(): BelongsTo
    {
        return $this->belongsTo(ErpTransactionCode::class, 'erp_code_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(CashTransactionDetail::class);
    }
}
