<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrRestaurant extends Model
{
    protected $table = 'qr_restaurants';

    protected $fillable = ['name', 'name_ar', 'slug', 'description', 'logo_path', 'theme', 'currency', 'timezone', 'locale', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function memberships()
    {
        return $this->hasMany(QrRestaurantUser::class, 'restaurant_id');
    }

    public function tables()
    {
        return $this->hasMany(QrTable::class, 'restaurant_id');
    }

    public function categories()
    {
        return $this->hasMany(QrMenuCategory::class, 'restaurant_id');
    }

    public function products()
    {
        return $this->hasMany(QrProduct::class, 'restaurant_id');
    }

    public function orders()
    {
        return $this->hasMany(QrOrder::class, 'restaurant_id');
    }

    public function tokens()
    {
        return $this->hasMany(QrToken::class, 'restaurant_id');
    }

    public function payments()
    {
        return $this->hasMany(QrPayment::class, 'restaurant_id');
    }

    public function sessions()
    {
        return $this->hasMany(QrTableSession::class, 'restaurant_id');
    }

    public function kitchenTokens()
    {
        return $this->hasMany(QrKitchenToken::class, 'restaurant_id');
    }

    public function waiterLinks()
    {
        return $this->hasMany(WaiterLink::class, 'restaurant_id');
    }

    public function driveThruTokens()
    {
        return $this->hasMany(QrDriveThruToken::class, 'restaurant_id');
    }

    public function themeSetting()
    {
        return $this->hasOne(QrThemeSetting::class, 'restaurant_id');
    }
}
