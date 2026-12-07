<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReceivedItem extends Model
{
    protected $fillable = [
        'goods_received_note_id',
        'wine_variant_id',
        'quantity_received',
    ];

    public function goodsReceivedNote()
    {
        return $this->belongsTo(GoodsReceivedNote::class);
    }

    public function wineVariant()
    {
        return $this->belongsTo(WineVariant::class);
    }
}
