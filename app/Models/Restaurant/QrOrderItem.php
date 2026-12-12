<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrOrderItem extends Model
{
    protected $table = 'qr_order_items';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'modifier_snapshot' => 'array',
            'base_price_cents' => 'integer',
            'modifier_total_cents' => 'integer',
            'price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }

    public function order()
    {
        return $this->belongsTo(QrOrder::class, 'qr_order_id');
    }

    public function product()
    {
        return $this->belongsTo(QrProduct::class, 'product_id');
    }
}
