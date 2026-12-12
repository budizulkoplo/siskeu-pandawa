<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialAccount extends Model
{
    use SoftDeletes;
    protected $fillable = ['code', 'name', 'bank_name', 'account_number', 'coa_id', 'opening_balance', 'current_balance', 'is_active'];
    protected $casts = ['opening_balance' => 'decimal:2', 'current_balance' => 'decimal:2', 'is_active' => 'boolean'];

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class);
    }
}
