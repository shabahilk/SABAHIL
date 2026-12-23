<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    public const CATEGORIES = ['Makanan', 'Minuman', 'Dessert'];

    protected $fillable = [
        'name', 'category', 'description', 'price',
        'stock', 'status', 'image_url', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class, 'menu_id');
    }

    public function imageSrc(): ?string
    {
        return $this->image_url ? asset('storage/' . $this->image_url) : null;
    }
}
