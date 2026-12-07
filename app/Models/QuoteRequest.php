<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteRequest extends Model
{
    protected $fillable = [
        'request_number',
        'user_id',
        'package_id',
        'guests',
        'preferred_date',
        'location',
        'budget_range',
        'requirements',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'package_id' => 'integer',
        'guests' => 'integer',
        'preferred_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
