<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrProduct extends Model
{
    protected $table = 'qr_products';

    protected $fillable = ['name', 'name_ar', 'description', 'description_ar', 'price', 'image_path', 'sort_order', 'is_active', 'qr_menu_category_id'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function modifierGroups()
    {
        return $this->hasMany(
            QrModifierGroup::class,
            'product_id'
        )->orderBy('sort_order')->orderBy('id');
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }

    public function category()
    {
        return $this->belongsTo(QrMenuCategory::class, 'qr_menu_category_id');
    }
}
