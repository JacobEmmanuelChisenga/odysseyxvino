<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WineImage extends Model
{
    protected $fillable = [
        'wine_id',
        'image_path',
        'is_primary',
        'sort_order',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function wine()
    {
        return $this->belongsTo(Wine::class);
    }
}
