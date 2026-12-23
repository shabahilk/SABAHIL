<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservasi_meja extends Model
{
    use HasFactory;

    protected $table = 'reservasi_mejas';

    protected $fillable = [
        'user_id',
        'meja_id',
        'tanggal_reservasi',
        'jam_reservasi',
        'okupani',
    ];
}
