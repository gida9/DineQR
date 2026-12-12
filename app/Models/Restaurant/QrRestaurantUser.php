<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrRestaurantUser extends Model
{
    protected $table = 'qr_restaurant_users';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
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
