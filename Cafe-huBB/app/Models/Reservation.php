<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    /** Status yang masih "memegang" meja. */
    public const ACTIVE_STATUSES = ['Menunggu Konfirmasi', 'Dikonfirmasi', 'Tereservasi', 'Terisi'];

    public const STATUSES = [
        'Menunggu Konfirmasi', 'Dikonfirmasi', 'Tereservasi',
        'Terisi', 'Selesai', 'Dibatalkan', 'Ditolak',
    ];

    protected $fillable = [
        'booking_code', 'user_id', 'table_id', 'visit_date', 'visit_time',
        'guests', 'reservation_fee', 'menu_subtotal', 'total_amount',
        'status', 'processed_by', 'notes',
    ];

    protected $casts = ['visit_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(CafeTable::class, 'table_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(Cancellation::class);
    }

    public function pendingCancellation(): HasOne
    {
        return $this->hasOne(Cancellation::class)->where('status', 'Menunggu');
    }

    public function visitAt(): \Illuminate\Support\Carbon
    {
        return \Illuminate\Support\Carbon::parse($this->visit_date->format('Y-m-d') . ' ' . $this->visit_time);
    }

    public function timeLabel(): string
    {
        return substr((string) $this->visit_time, 0, 5);
    }

    public function badgeClass(): string
    {
        return match ($this->status) {
            'Menunggu Konfirmasi' => 'warn',
            'Dikonfirmasi', 'Tereservasi' => 'info',
            'Terisi' => 'primary',
            'Selesai' => 'ok',
            default => 'bad',
        };
    }
}
