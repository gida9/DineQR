<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrOrder extends Model
{
    protected $table = 'qr_orders';

    protected $guarded = ['*'];
    protected $hidden = ['customer_phone', 'customer_name'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_total' => 'decimal:2',
            'accepted_at' => 'datetime',
            'preparing_at' => 'datetime',
            'ready_at' => 'datetime',
            'served_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }

    public function table()
    {
        return $this->belongsTo(QrTable::class, 'table_id');
    }

    public function session()
    {
        return $this->belongsTo(QrTableSession::class, 'session_id');
    }

    public function token()
    {
        return $this->belongsTo(QrToken::class, 'token_id');
    }

    public function waiterLink()
    {
        return $this->belongsTo(WaiterLink::class, 'waiter_link_id');
    }

    public function items()
    {
        return $this->hasMany(QrOrderItem::class, 'qr_order_id');
    }

    public function splits()
    {
        return $this->hasMany(QrOrderSplit::class, 'order_id');
    }

    public function payments()
    {
        return $this->hasMany(QrPayment::class, 'order_id');
    }

    public function statusHistory()
    {
        return $this->hasMany(QrOrderStatusHistory::class, 'order_id');
    }
}
