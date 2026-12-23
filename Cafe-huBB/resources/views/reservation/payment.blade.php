@extends('layouts.app')
@section('title', 'Reservasi - Pembayaran')
@section('content')
<h1>Ringkasan &amp; pembayaran</h1>
<p class="muted">Langkah 4 dari 4 · Periksa Booking Summary lalu pilih metode pembayaran.</p>

<div class="grid g2" style="align-items:start">
    <div class="card">
        <h3>Booking Summary</h3>
        <p style="margin-top:0">
            <b>{{ \Illuminate\Support\Carbon::parse($draft['date'])->translatedFormat('l, d F Y') }}</b> · {{ $draft['time'] }}<br>
            Meja <b>{{ $table['code'] }}</b> ({{ $table['room_name'] }}) · {{ $draft['guests'] }} tamu
        </p>
        <div class="table-wrap">
        <table>
            <tr><th>Item</th><th class="right">Qty</th><th class="right">Subtotal</th></tr>
            <tr><td>Biaya reservasi meja {{ $table['code'] }}</td><td class="right">1</td><td class="right">Rp {{ number_format($fee, 0, ',', '.') }}</td></tr>
            @foreach($summary['items'] as $it)
                <tr><td>{{ $it['menu']->name }}</td><td class="right">{{ $it['qty'] }}</td><td class="right">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</td></tr>
            @endforeach
            <tr><th colspan="2" class="right">Total tagihan</th><th class="right">Rp {{ number_format($total, 0, ',', '.') }}</th></tr>
        </table>
        </div>
        <p class="muted" style="font-size:.85rem;margin-bottom:0"><a href="{{ route('reservation.menu') }}">← ubah menu</a> · <a href="{{ route('reservation.denah') }}">ubah meja</a></p>
    </div>

    <div class="card">
        <h3>Metode pembayaran</h3>
        <form method="POST" action="{{ route('reservation.store') }}" enctype="multipart/form-data">
            @csrf
            <label class="check"><input type="radio" name="method" value="Transfer Bank" {{ old('method', 'Transfer Bank') === 'Transfer Bank' ? 'checked' : '' }}> Transfer Bank</label>
            <div id="transferBox" style="margin:8px 0 14px 24px">
                {{-- GANTI dengan data rekening café yang sebenarnya --}}
                <div class="alert success" style="margin-bottom:8px">Transfer ke <b>BCA 1234567890</b> a.n. <b>CAFÉ HUB</b><br>Nominal: <b>Rp {{ number_format($total, 0, ',', '.') }}</b></div>
                <label>Unggah bukti transfer (JPG/PNG/WEBP/PDF, maks. 3 MB)</label>
                <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf">
            </div>

            <label class="check"><input type="radio" name="method" value="Cash On Site" {{ old('method') === 'Cash On Site' ? 'checked' : '' }}> Bayar langsung di café (Cash On Site)</label>
            <p class="muted" style="margin:4px 0 14px 24px;font-size:.85rem">Status pembayaran: <i>Belum Dibayar</i> sampai Admin/Kasir mencatat pembayaran Anda di café.</p>

            <button class="btn alt" style="width:100%">Kirim reservasi</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const radios = document.querySelectorAll('input[name=method]');
    const box = document.getElementById('transferBox');
    function sync() { box.style.display = document.querySelector('input[name=method]:checked').value === 'Transfer Bank' ? '' : 'none'; }
    radios.forEach(r => r.addEventListener('change', sync)); sync();
})();
</script>
@endpush
