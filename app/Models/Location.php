<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use SoftDeletes;
    protected $fillable = ['code', 'name', 'address', 'customer_id', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
    public function customer() { return $this->belongsTo(Customer::class); }
}
