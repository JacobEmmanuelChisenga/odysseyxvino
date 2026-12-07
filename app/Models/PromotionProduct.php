<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionProduct extends Model
{
    protected $fillable = [
        'promotion_id',
        'wine_id',
    ];

    public function promotion()
    {
        return $this->belongsTo(Promotion::class);
    }

    public function wine()
    {
        return $this->belongsTo(Wine::class);
    }
}
