<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrTableSession extends Model
{
    protected $table = 'qr_table_sessions';

    protected $guarded = ['*'];
    protected $hidden = ['session_key'];

    protected function casts(): array
    {
        return [
            'guest_count' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }

    public function table()
    {
        return $this->belongsTo(QrTable::class, 'table_id');
    }

    public function orders()
    {
        return $this->hasMany(QrOrder::class, 'session_id');
    }
}
