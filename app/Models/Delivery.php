<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    protected $fillable = [
        'order_id',
        'delivery_driver_id',
        'status',
        'assigned_at',
        'picked_up_at',
        'out_for_delivery_at',
        'delivered_at',
        'delivery_notes',
        'delivery_date',
        'delivery_time_slot_id',
        'delivery_address',
        'proof_of_delivery',
        'recipient_name',
        'recipient_phone',
        'failure_reason',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'out_for_delivery_at' => 'datetime',
        'delivered_at' => 'datetime',
        'delivery_date' => 'date',
        'delivery_time_slot_id' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function deliveryDriver()
    {
        return $this->belongsTo(DeliveryDriver::class);
    }

    public function deliveryTimeSlot()
    {
        return $this->belongsTo(DeliveryTimeSlot::class);
    }

    public function displayAddress(): string
    {
        return trim((string) ($this->delivery_address ?: $this->order?->delivery_address ?: ''));
    }

    public function customerPhone(): ?string
    {
        return $this->recipient_phone ?: $this->order?->user?->phone;
    }

    public function mapsUrl(): ?string
    {
        $address = $this->displayAddress();

        if ($address === '') {
            return null;
        }

        return 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($address);
    }

    public function telUrl(): ?string
    {
        $phone = preg_replace('/\s+/', '', (string) $this->customerPhone());

        return filled($phone) ? 'tel:'.$phone : null;
    }
}
