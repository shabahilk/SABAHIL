@extends('layouts.app')
@section('title', 'Reservasi - Pilih Menu')
@section('content')
<h1>Pilih menu</h1>
<p class="muted">Langkah 3 dari 4 · Opsional. Anda boleh melewati langkah ini bila hanya ingin memesan meja.</p>

<form method="POST" action="{{ route('reservation.cart') }}" id="cartForm">
    @csrf
    <div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
        <div>
            @forelse($menus as $category => $items)
                <div class="card">
                    <h3>{{ $category }}</h3>
                    @foreach($items as $m)
                        @php($ok = $m->status === 'Tersedia' && $m->stock > 0)
                        <div class="menu-card" style="padding:10px 0;border-bottom:1px solid var(--line)">
                            @if($m->imageSrc())<img src="{{ $m->imageSrc() }}" alt="">@else<div class="thumb ph">🍽️</div>@endif
                            <div style="flex:1">
                                <b>{{ $m->name }}</b>
                                @if(! $ok)<span class="badge bad">Habis</span>@elseif($m->stock <= 5)<span class="badge warn">Sisa {{ $m->stock }}</span>@endif
                                <div class="muted" style="font-size:.85rem">{{ $m->description }}</div>
                                <b>Rp {{ number_format($m->price, 0, ',', '.') }}</b>
                            </div>
                            <input class="qty" type="number" min="0" max="{{ min(50, $m->stock) }}"
                                   name="qty[{{ $m->id }}]" value="{{ old('qty.' . $m->id, $cart[$m->id] ?? 0) }}"
                                   data-price="{{ $m->price }}" data-name="{{ $m->name }}" {{ $ok ? '' : 'disabled' }}>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="card muted">Belum ada menu yang tersedia.</div>
            @endforelse
        </div>

        <div class="card sticky-sum">
            <h3>Ringkasan sementara</h3>
            <div id="lines" class="muted">Belum ada menu dipilih.</div>
            <hr style="border:0;border-top:1px solid var(--line)">
            <p>Subtotal menu: <b id="sub">Rp 0</b></p>
            <button class="btn alt" style="width:100%">Lanjut ke pembayaran →</button>
            <p class="center" style="margin-bottom:0"><a href="{{ route('reservation.denah') }}">← kembali ke denah</a></p>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const inputs = [...document.querySelectorAll('#cartForm input.qty')];
    const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
    function calc() {
        let sum = 0, html = '';
        inputs.forEach(i => {
            const q = parseInt(i.value || 0, 10);
            if (q > 0) { const l = q * Number(i.dataset.price); sum += l; html += '<div>' + q + '× ' + i.dataset.name + ' — ' + rp(l) + '</div>'; }
        });
        document.getElementById('lines').innerHTML = html || 'Belum ada menu dipilih.';
        document.getElementById('sub').textContent = rp(sum);
    }
    inputs.forEach(i => i.addEventListener('input', calc));
    calc();
})();
</script>
@endpush
