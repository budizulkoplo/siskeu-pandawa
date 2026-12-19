<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpnameItem extends Model
{
    protected $fillable = ['stock_opname_id', 'item_id', 'system_quantity', 'actual_quantity', 'is_manual'];
    protected $casts = ['system_quantity' => 'decimal:3', 'actual_quantity' => 'decimal:3', 'is_manual' => 'boolean'];
    public function item() { return $this->belongsTo(Item::class); }
}
