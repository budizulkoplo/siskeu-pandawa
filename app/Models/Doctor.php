<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Doctor extends Model
{
    use SoftDeletes;
    protected $fillable = ['customer_id', 'code', 'name', 'specialty', 'phone', 'email', 'fee_percent', 'is_active'];
    protected $casts = ['fee_percent' => 'decimal:3', 'is_active' => 'boolean'];
    public function customer() { return $this->belongsTo(Customer::class); }
}
