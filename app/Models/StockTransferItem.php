<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransferItem extends Model
{
    protected $fillable = [
        'stock_transfer_id',
        'wine_variant_id',
        'quantity_requested',
        'quantity_dispatched',
        'quantity_received',
        'discrepancy_quantity',
        'discrepancy_reason',
    ];

    protected $casts = [
        'quantity_requested' => 'integer',
        'quantity_dispatched' => 'integer',
        'quantity_received' => 'integer',
        'discrepancy_quantity' => 'integer',
    ];

    public function transfer()
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function wineVariant()
    {
        return $this->belongsTo(WineVariant::class);
    }

    public function quantityInTransit(): int
    {
        if ($this->relationLoaded('transfer') && $this->transfer?->status === 'dispatched') {
            return (int) $this->quantity_dispatched;
        }

        return 0;
    }
}
