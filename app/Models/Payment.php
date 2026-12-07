<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'experience_booking_id',
        'user_id',
        'payment_method',
        'provider',
        'phone',
        'transaction_reference',
        'idempotency_key',
        'external_id',
        'amount',
        'currency',
        'status',
        'provider_status',
        'payer_message',
        'meta',
        'paid_at',
        'failed_at',
        'refunded_at',
        'refund_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'meta' => 'array',
        'paid_at' => 'datetime',
        'failed_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function experienceBooking(): BelongsTo
    {
        return $this->belongsTo(ExperienceBooking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'successful';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
    }
}
