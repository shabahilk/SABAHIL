<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    public const CATEGORIES = ['Indoor', 'Outdoor', 'Private Room'];

    protected $fillable = ['name', 'category', 'image_url', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function imageSrc(): ?string
    {
        return $this->image_url ? asset('storage/' . $this->image_url) : null;
    }

    public function tables(): HasMany
    {
        return $this->hasMany(CafeTable::class, 'room_id');
    }
}
