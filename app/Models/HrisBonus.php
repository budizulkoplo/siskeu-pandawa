<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HrisBonus extends Model
{
    use SoftDeletes;

    protected $table = 'hris_bonuses';

    protected $fillable = [
        'employee_id',
        'period',
        'description',
        'amount',
        'created_by',
    ];

    protected $casts = [
        'period' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }
}
