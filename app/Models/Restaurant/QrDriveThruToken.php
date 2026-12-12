<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrDriveThruToken extends Model
{
    protected $table = 'qr_drive_thru_tokens';

    protected $guarded = ['*'];
    protected $hidden = ['token'];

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
