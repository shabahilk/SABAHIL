@extends('layouts.app')
@section('title', 'Detail Reservasi')
@section('content')
<p><a href="{{ route('admin.reservations') }}">← Daftar reservasi</a></p>
<h1>{{ $reservation->booking_code }} <span class="badge {{ $reservation->badgeClass() }}">{{ $reservation->status }}</span></h1>

<div class="grid g2" style="align-items:start">
    <div>
        <div class="card">
            <h3>Detail</h3>
            <p>Pelanggan: <b>{{ $reservation->user->name }}</b> ({{ $reservation->user->email }}{{ $reservation->user->phone ? ' · ' . $reservation->user->phone : '' }})<br>
               Jadwal: <b>{{ $reservation->visit_date->translatedFormat('l, d F Y') }}</b>, {{ $reservation->timeLabel() }}<br>
               Meja: <b>{{ $reservation->table->table_code }}</b> ({{ $reservation->table->room->name }}) · {{ $reservation->guests }} tamu<br>
               Diproses oleh: {{ $reservation->processor->name ?? '-' }}</p>
            <div class="table-wrap">
            <table>
                <tr><th>Item</th><th class="right">Qty</th><th class="right">Harga</th><th class="right">Subtotal</th></tr>
                <tr><td>Biaya reservasi</td><td class="right">1</td><td class="right">-</td><td class="right">Rp {{ number_format($reservation->reservation_fee, 0, ',', '.') }}</td></tr>
                @foreach($reservation->items as $it)
                    <tr><td>{{ $it->menu->name }}</td><td class="right">{{ $it->quantity }}</td><td class="right">Rp {{ number_format($it->unit_price, 0, ',', '.') }}</td><td class="right">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td></tr>
                @endforeach
                <tr><th colspan="3" class="right">Total</th><th class="right">Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}</th></tr>
            </table>
            </div>
        </div>

        <div class="card">
            <h3>Ubah status reservasi</h3>
            @if(in_array($reservation->status, ['Selesai', 'Dibatalkan', 'Ditolak']))
                <p class="muted">Reservasi sudah final.</p>
            @else
                <form method="POST" action="{{ route('admin.reservations.status', $reservation) }}" class="inline">
                    @csrf
                    <button name="status" value="Tereservasi" class="btn sm">Konfirmasi (Tereservasi)</button>
                    <button name="status" value="Terisi" class="btn sm alt">Pelanggan tiba (Terisi)</button>
                    <button name="status" value="Selesai" class="btn sm ok">Selesai</button>
                    <button name="status" value="Ditolak" class="btn sm danger" onclick="return confirm('Tolak reservasi ini? Stok menu akan dikembalikan.')">Tolak</button>
                </form>
            @endif
        </div>
    </div>

    <div>
        <div class="card">
            <h3>Pembayaran</h3>
            @php($p = $reservation->payment)
            @if($p)
                <p>Metode: <b>{{ $p->method }}</b> · Nominal: <b>Rp {{ number_format($p->amount, 0, ',', '.') }}</b><br>
                   Status: <span class="badge {{ $p->badgeClass() }}">{{ $p->status }}</span><br>
                   @if($p->verifier)Diverifikasi: {{ $p->verifier->name }} @if($p->verified_at)· {{ $p->verified_at->format('d M Y H:i') }}@endif<br>@endif
                   @if($p->rejection_reason)<span class="muted">Alasan penolakan: {{ $p->rejection_reason }}</span>@endif</p>
                @if($p->proofUrl())
                    <p><a href="{{ $p->proofUrl() }}" target="_blank" rel="noopener">Buka bukti transfer ↗</a></p>
                    @if(\Illuminate\Support\Str::endsWith(strtolower($p->proof_file), ['.jpg','.jpeg','.png','.webp']))
                        <img src="{{ $p->proofUrl() }}" alt="Bukti transfer" style="max-width:100%;border-radius:10px;border:1px solid var(--line)">
                    @endif
                @endif

                @if($p->status !== 'Terkonfirmasi' && ! in_array($reservation->status, ['Dibatalkan', 'Ditolak']))
                    <form method="POST" action="{{ route('admin.reservations.payment', $reservation) }}">
                        @csrf
                        @if($p->method === 'Transfer Bank')
                            <label>Alasan (wajib jika ditolak)</label>
                            <input name="rejection_reason" placeholder="mis. nominal tidak sesuai">
                        @endif
                        <p>
                            <button name="decision" value="Terkonfirmasi" class="btn sm ok">{{ $p->method === 'Cash On Site' ? 'Catat pembayaran diterima' : 'Verifikasi pembayaran' }}</button>
                            @if($p->method === 'Transfer Bank')<button name="decision" value="Ditolak" class="btn sm danger">Tolak bukti</button>@endif
                        </p>
                    </form>
                @endif
            @endif
        </div>

        <div class="card">
            <h3>Pembatalan</h3>
            @forelse($reservation->cancellations as $c)
                <form method="POST" action="{{ route('admin.cancellations.process', $c) }}" style="padding:6px 0">
                    @csrf
                    <span class="badge {{ $c->status === 'Disetujui' ? 'ok' : ($c->status === 'Ditolak' ? 'bad' : 'warn') }}">{{ $c->status }}</span>
                    {{ $c->reason }}
                    @if($c->status === 'Menunggu')
                        <input name="admin_note" placeholder="Catatan admin" style="margin:6px 0">
                        <button name="decision" value="Disetujui" class="btn sm ok">Setujui</button>
                        <button name="decision" value="Ditolak" class="btn sm danger">Tolak</button>
                    @else
                        <br><span class="muted">Diproses {{ $c->processor->name ?? '-' }} · {{ optional($c->processed_at)->format('d M Y H:i') }}{{ $c->admin_note ? ' · ' . $c->admin_note : '' }}</span>
                    @endif
                </form>
            @empty
                <p class="muted">Tidak ada permohonan pembatalan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
