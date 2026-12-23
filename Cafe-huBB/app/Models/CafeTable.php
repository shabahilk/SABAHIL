<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeTable extends Model
{
    public const STATUSES = ['Tersedia', 'Tereservasi', 'Terisi', 'Nonaktif'];
    public const SHAPES = ['round', 'rect', 'vip'];

    protected $fillable = [
        'room_id', 'table_code', 'capacity', 'pos_x', 'pos_y',
        'shape', 'reservation_fee', 'status',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'table_id');
    }
}
