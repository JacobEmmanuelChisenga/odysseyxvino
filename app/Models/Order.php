<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'warehouse_id',
        'order_number',
        'idempotency_key',
        'subtotal',
        'discount',
        'delivery_fee',
        'vat_amount',
        'total_amount',
        'payment_status',
        'order_status',
        'stock_state',
        'address_id',
        'delivery_zone_id',
        'delivery_date',
        'delivery_time_slot_id',
        'delivery_address',
        'delivery_latitude',
        'delivery_longitude',
        'delivery_zone_name',
        'delivery_area',
        'delivery_notes',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'warehouse_id' => 'integer',
        'address_id' => 'integer',
        'delivery_zone_id' => 'integer',
        'delivery_time_slot_id' => 'integer',
        'delivery_date' => 'date',
        'delivery_latitude' => 'decimal:8',
        'delivery_longitude' => 'decimal:8',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusEvents()
    {
        return $this->hasMany(OrderStatusEvent::class)->latest('id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function deliveries()
    {
        return $this->hasMany(Delivery::class);
    }

    public function address()
    {
        return $this->belongsTo(Address::class);
    }

    public function deliveryZone()
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    public function deliveryTimeSlot()
    {
        return $this->belongsTo(DeliveryTimeSlot::class);
    }
}
