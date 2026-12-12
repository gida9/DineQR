<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrThemeSetting extends Model
{
    protected $table = 'qr_theme_settings';

    protected $fillable = ['customer_layout', 'logo_alignment', 'logo_card', 'menu_icon_path', 'logo_path', 'background_image', 'background_opacity', 'primary_color', 'secondary_color', 'background_color', 'text_color', 'heading_color', 'price_color', 'header_bg_color', 'header_text_color', 'category_bg_color', 'category_text_color', 'button_bg_color', 'button_text_color', 'muted_text_color', 'font_family', 'font_size_base', 'font_weight', 'font_size', 'heading_font_size', 'description_font_size', 'logo_size', 'layout_mode', 'left_width', 'right_width', 'left_bg_type', 'left_bg_value', 'right_bg_type', 'right_bg_value'];

    protected function casts(): array
    {
        return [
            'background_opacity' => 'float',
            'font_size' => 'integer',
            'font_size_base' => 'integer',
            'font_weight' => 'integer',
            'heading_font_size' => 'integer',
            'description_font_size' => 'integer',
            'logo_size' => 'integer',
            'left_width' => 'integer',
            'right_width' => 'integer',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }
}
