<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class WaiterLink extends Model
{
    protected $table = 'qr_waiter_links';

    protected $guarded = ['*'];
    protected $hidden = ['password_hash', 'code'];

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

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
