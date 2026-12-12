<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrPayment extends Model
{
    protected $table = 'qr_payments';

    protected $guarded = ['*'];
    protected $hidden = ['idempotency_key', 'gateway_transaction_id', 'reference'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }

    public function order()
    {
        return $this->belongsTo(QrOrder::class, 'order_id');
    }

    public function split()
    {
        return $this->belongsTo(QrOrderSplit::class, 'split_id');
    }

    public function recordedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'recorded_by');
    }
}
