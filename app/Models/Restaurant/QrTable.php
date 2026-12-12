<?php

namespace App\Models\Restaurant;

use Illuminate\Database\Eloquent\Model;

class QrTable extends Model
{
    protected $table = 'qr_tables';

    protected $fillable = ['name', 'code', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'capacity' => 'integer',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(QrRestaurant::class, 'restaurant_id');
    }

    public function qrToken()
    {
        return $this->hasOne(QrToken::class, 'table_id');
    }

    public function orders()
    {
        return $this->hasMany(QrOrder::class, 'table_id');
    }

    public function sessions()
    {
        return $this->hasMany(QrTableSession::class, 'table_id');
    }
}
