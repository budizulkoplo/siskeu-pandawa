<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryOrder extends Model
{
    use SoftDeletes;
    protected $fillable = ['delivery_no', 'invoice_id', 'customer_id', 'source_location_id', 'destination_location_id', 'delivery_date', 'shipping_address', 'recipient_name', 'recipient_signature', 'status', 'notes', 'created_by'];
    protected $casts = ['delivery_date' => 'date'];
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function sourceLocation() { return $this->belongsTo(Location::class, 'source_location_id'); }
    public function destinationLocation() { return $this->belongsTo(Location::class, 'destination_location_id'); }
    public function items() { return $this->hasMany(DeliveryOrderItem::class); }
    public function isConsignment(): bool
    {
        return $this->invoice_id === null
            && $this->source_location_id === null
            && $this->destination_location_id !== null
            && InventoryMovement::where('reference_type', self::class)
                ->where('reference_id', $this->id)
                ->where('movement_type', 'opening_balance')
                ->exists();
    }
}
