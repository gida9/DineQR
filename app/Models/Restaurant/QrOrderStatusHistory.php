<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrOrderStatusHistory extends Model
{
    protected $table = 'qr_order_status_history';

    protected $guarded = ['*'];
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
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

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
