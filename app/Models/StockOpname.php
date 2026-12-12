<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpname extends Model
{
    protected $fillable = ['opname_no', 'location_id', 'opname_date', 'status', 'notes', 'closed_by', 'closed_at'];
    protected $casts = ['opname_date' => 'date', 'closed_at' => 'datetime'];
    public function location() { return $this->belongsTo(Location::class); }
    public function items() { return $this->hasMany(StockOpnameItem::class); }
}
