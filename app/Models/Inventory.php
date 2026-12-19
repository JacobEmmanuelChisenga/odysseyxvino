<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $fillable = [
        'warehouse_id',
        'wine_variant_id',
        'quantity',
        'quantity_reserved',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'quantity_reserved' => 'integer',
    ];

    protected static function booted(): void
    {
        $sync = function (Inventory $inventory): void {
            app(\App\Services\Dispatch\BranchInventoryService::class)
                ->syncVariant((int) $inventory->wine_variant_id);
        };

        static::saved($sync);
        static::deleted($sync);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function wineVariant()
    {
        return $this->belongsTo(WineVariant::class);
    }
}
