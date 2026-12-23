@extends('layouts.app')
@section('title', 'Detail Reservasi')
@section('content')
<p><a href="{{ route('reservation.history') }}">← Riwayat</a></p>
<h1>Reservasi {{ $reservation->booking_code }}</h1>

<div class="grid g2" style="align-items:start">
    <div class="card">
        <h3>Detail</h3>
        <p>Status: <span class="badge {{ $reservation->badgeClass() }}">{{ $reservation->status }}</span><br>
           Jadwal: <b>{{ $reservation->visit_date->translatedFormat('l, d F Y') }}</b>, {{ $reservation->timeLabel() }}<br>
           Meja: <b>{{ $reservation->table->table_code }}</b> ({{ $reservation->table->room->name }})<br>
           Tamu: {{ $reservation->guests }}</p>
        <div class="table-wrap">
        <table>
            <tr><th>Item</th><th class="right">Qty</th><th class="right">Subtotal</th></tr>
            <tr><td>Biaya reservasi</td><td class="right">1</td><td class="right">Rp {{ number_format($reservation->reservation_fee, 0, ',', '.') }}</td></tr>
            @foreach($reservation->items as $it)
                <tr><td>{{ $it->menu->name }}</td><td class="right">{{ $it->quantity }}</td><td class="right">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td></tr>
            @endforeach
            <tr><th colspan="2" class="right">Total</th><th class="right">Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}</th></tr>
        </table>
        </div>
    </div>

    <div>
        <div class="card">
            <h3>Pembayaran</h3>
            @php($p = $reservation->payment)
            @if($p)
                <p>Metode: <b>{{ $p->method }}</b><br>Status: <span class="badge {{ $p->badgeClass() }}">{{ $p->status }}</span><br>
                   Nominal: <b>Rp {{ number_format($p->amount, 0, ',', '.') }}</b></p>
                @if($p->proofUrl())<p><a href="{{ $p->proofUrl() }}" target="_blank" rel="noopener">Lihat bukti transfer</a></p>@endif
                @if($p->status === 'Ditolak')
                    <div class="alert error">Bukti ditolak: {{ $p->rejection_reason }}</div>
                    <form method="POST" action="{{ route('reservation.proof', $reservation) }}" enctype="multipart/form-data">
                        @csrf
                        <label>Unggah ulang bukti transfer</label>
                        <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                        <p><button class="btn sm">Kirim ulang</button></p>
                    </form>
                @endif
            @endif
        </div>

        <div class="card">
            <h3>Pembatalan</h3>
            @foreach($reservation->cancellations as $c)
                <p style="margin:.3em 0">
                    <span class="badge {{ $c->status === 'Disetujui' ? 'ok' : ($c->status === 'Ditolak' ? 'bad' : 'warn') }}">{{ $c->status }}</span>
                    — {{ $c->reason }}
                    @if($c->admin_note)<br><span class="muted">Catatan admin: {{ $c->admin_note }}</span>@endif
                </p>
            @endforeach

            @if($canCancel)
                <form method="POST" action="{{ route('reservation.cancel', $reservation) }}" onsubmit="return confirm('Ajukan pembatalan reservasi ini?')">
                    @csrf
                    <label>Alasan pembatalan</label>
                    <textarea name="reason" rows="3" required>{{ old('reason') }}</textarea>
                    <p><button class="btn danger sm">Ajukan Pembatalan</button></p>
                </form>
            @elseif($reservation->cancellations->isEmpty())
                <p class="muted">Reservasi ini tidak dapat diajukan pembatalan.</p>
            @endif
        </div>
    </div>
</div>
@endsection
