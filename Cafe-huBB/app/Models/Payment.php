<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const METHODS = ['Transfer Bank', 'Cash On Site'];

    protected $fillable = [
        'reservation_id', 'method', 'amount', 'proof_file', 'status',
        'rejection_reason', 'verified_by', 'verified_at',
    ];

    protected $casts = ['verified_at' => 'datetime'];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function proofUrl(): ?string
    {
        return $this->proof_file ? asset('storage/' . $this->proof_file) : null;
    }

    public function badgeClass(): string
    {
        return match ($this->status) {
            'Terkonfirmasi' => 'ok',
            'Menunggu Verifikasi' => 'warn',
            'Ditolak' => 'bad',
            default => 'muted',
        };
    }
}
