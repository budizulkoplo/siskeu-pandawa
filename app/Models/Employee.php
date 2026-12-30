<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id', 'employee_no', 'name', 'position', 'phone', 'email', 'address', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
