<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WineVariant extends Model
{
    protected $fillable = [
        'wine_id',
        'sku',
        'barcode',
        'vintage',
        'volume_ml',
        'packaging_type',
        'cost_price',
        'selling_price',
        'status',
        'stock_quantity',
    ];

    protected $casts = [
        'status' => 'boolean',
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'stock_quantity' => 'integer',
    ];

    public function wine(): BelongsTo
    {
        return $this->belongsTo(Wine::class);
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function goodsReceivedItems(): HasMany
    {
        return $this->hasMany(GoodsReceivedItem::class);
    }

    public function isInStock(): bool
    {
        return $this->status && $this->stock_quantity > 0;
    }

    public function getLabelAttribute(): string
    {
        $wine = $this->relationLoaded('wine') ? $this->wine?->name : $this->wine()->value('name');
        $volume = $this->volume_ml ? "{$this->volume_ml}ml" : 'variant';

        return trim(($wine ?: 'Wine')." · {$volume}".($this->sku ? " ({$this->sku})" : ''));
    }
}
