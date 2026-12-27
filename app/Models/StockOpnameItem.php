<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpnameItem extends Model
{
    protected $fillable = ['stock_opname_id', 'item_id', 'opening_quantity', 'usage_quantity', 'system_quantity', 'actual_quantity', 'is_manual', 'calculated_at'];
    protected $casts = ['opening_quantity' => 'decimal:3', 'usage_quantity' => 'decimal:3', 'system_quantity' => 'decimal:3', 'actual_quantity' => 'decimal:3', 'is_manual' => 'boolean', 'calculated_at' => 'datetime'];
    public function item() { return $this->belongsTo(Item::class); }
}
