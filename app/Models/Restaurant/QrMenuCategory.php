<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrMenuCategory extends Model
{
    protected $table = 'qr_menu_categories';

    protected $fillable = ['name', 'name_ar', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }

    public function products()
    {
        return $this->hasMany(QrProduct::class, 'qr_menu_category_id');
    }
}
