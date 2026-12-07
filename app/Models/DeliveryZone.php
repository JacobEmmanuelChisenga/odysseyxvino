<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $fillable = [
        'name',
        'delivery_fee',
        'areas',
        'estimated_delivery_minutes_min',
        'estimated_delivery_minutes_max',
        'status',
    ];

    protected $casts = [
        'delivery_fee' => 'decimal:2',
        'areas' => 'array',
        'estimated_delivery_minutes_min' => 'integer',
        'estimated_delivery_minutes_max' => 'integer',
        'status' => 'boolean',
    ];
}
