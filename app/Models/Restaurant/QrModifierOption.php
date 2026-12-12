<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

final class QrModifierOption extends Model
{
    protected $table = 'qr_modifier_options';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function group()
    {
        return $this->belongsTo(
            QrModifierGroup::class,
            'group_id'
        );
    }
}
