<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrPaymentItemAllocation extends Model
{
    protected $fillable = [
        'restaurant_id',
        'payment_id',
        'order_id',
        'order_item_id',
        'unit_number',
        'quantity',
        'amount_cents',
        'allocation_type',
    ];

    protected function casts(): array
    {
        return [
            'restaurant_id' => 'integer',
            'payment_id' => 'integer',
            'order_id' => 'integer',
            'order_item_id' => 'integer',
            'unit_number' => 'integer',
            'quantity' => 'integer',
            'amount_cents' => 'integer',
        ];
    }
}
