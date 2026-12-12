<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

final class QrModifierGroup extends Model
{
    protected $table = 'qr_modifier_groups';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'min_choices' => 'integer',
            'max_choices' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product()
    {
        return $this->belongsTo(
            QrProduct::class,
            'product_id'
        );
    }

    public function options()
    {
        return $this->hasMany(
            QrModifierOption::class,
            'group_id'
        )->orderBy('sort_order')->orderBy('id');
    }
}
