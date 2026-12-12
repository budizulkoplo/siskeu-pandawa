<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;
    protected $fillable = ['code', 'name', 'category', 'location_id', 'address', 'phone', 'email', 'npwp', 'pic', 'status', 'notes'];
    public function doctors() { return $this->hasMany(Doctor::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }
}
