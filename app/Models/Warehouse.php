<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = [
        'name',
        'code',
        'location',
        'city',
        'address',
        'latitude',
        'longitude',
        'phone',
        'opens_at',
        'closes_at',
        'delivers',
        'manager_id',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'delivers' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function deliveryZones()
    {
        return $this->hasMany(DeliveryZone::class);
    }
}
