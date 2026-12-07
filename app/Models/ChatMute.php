<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMute extends Model
{
    protected $fillable = [
        'user_id',
        'muted_until',
        'muted_by',
        'reason',
    ];

    protected $casts = [
        'muted_until' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mutedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'muted_by');
    }

    public function isActive(): bool
    {
        return $this->muted_until === null || $this->muted_until->isFuture();
    }
}
