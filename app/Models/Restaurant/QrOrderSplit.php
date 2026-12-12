<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrOrderSplit extends Model
{
    protected $table = 'qr_order_splits';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_total' => 'decimal:2',
            'split_no' => 'integer',
            'parts' => 'integer',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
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

    public function payments()
    {
        return $this->hasMany(QrPayment::class, 'split_id');
    }
}
