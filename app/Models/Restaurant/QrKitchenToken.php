<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrKitchenToken extends Model
{
    protected $table = 'qr_kitchen_tokens';

    protected $guarded = ['*'];
    protected $hidden = ['token_hash', 'password_hash'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }
}
