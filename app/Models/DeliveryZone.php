<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $fillable = [
        'warehouse_id',
        'name',
        'delivery_fee',
        'min_radius_km',
        'max_radius_km',
        'areas',
        'estimated_delivery_minutes_min',
        'estimated_delivery_minutes_max',
        'status',
    ];

    protected $casts = [
        'warehouse_id' => 'integer',
        'delivery_fee' => 'decimal:2',
        'min_radius_km' => 'decimal:2',
        'max_radius_km' => 'decimal:2',
        'areas' => 'array',
        'estimated_delivery_minutes_min' => 'integer',
        'estimated_delivery_minutes_max' => 'integer',
        'status' => 'boolean',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
}
