<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransferEvent extends Model
{
    protected $fillable = [
        'stock_transfer_id',
        'action',
        'from_status',
        'to_status',
        'user_id',
        'notes',
    ];

    public function transfer()
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
