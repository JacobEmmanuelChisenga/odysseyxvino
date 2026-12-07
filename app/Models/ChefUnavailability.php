<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChefUnavailability extends Model
{
    protected $fillable = [
        'chef_id',
        'date',
        'start_time',
        'end_time',
        'reason',
    ];

    protected $casts = [
        'chef_id' => 'integer',
        'date' => 'date',
    ];

    public function chef(): BelongsTo
    {
        return $this->belongsTo(Chef::class);
    }
}
