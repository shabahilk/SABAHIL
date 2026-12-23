@extends('layouts.app')
@section('title', 'Reservasi - Pilih Meja')
@section('content')
<h1>Pilih meja</h1>
<p class="muted">Langkah 2 dari 4 · {{ \Illuminate\Support\Carbon::parse($draft['date'])->translatedFormat('l, d F Y') }}, pukul {{ $draft['time'] }} · {{ $draft['guests'] }} tamu
    · <a href="{{ route('reservation.create') }}">ubah jadwal</a></p>

<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
    <div class="card">
        <div class="tabs" id="roomTabs">
            @foreach($rooms as $i => $room)
                <button type="button" data-room="{{ $room->id }}" class="{{ $i === 0 ? 'on' : '' }}">{{ $room->name }} <small>({{ $room->category }})</small></button>
            @endforeach
        </div>

        <div class="legend">
            <span><i style="background:var(--ok)"></i>Tersedia</span>
            <span><i style="background:var(--warn)"></i>Tereservasi</span>
            <span><i style="background:var(--bad)"></i>Terisi</span>
            <span><i style="background:#999"></i>Nonaktif</span>
            <span><i style="background:#8aa5b8"></i>Kapasitas kurang</span>
        </div>

        <div class="floor" id="floor">
            @foreach($tables as $t)
                <button type="button"
                        class="tbl {{ $t['shape'] }} s-{{ $t['status'] }} {{ $t['too_small'] ? 'too-small' : '' }}"
                        data-id="{{ $t['id'] }}" data-room="{{ $t['room_id'] }}"
                        data-code="{{ $t['code'] }}" data-capacity="{{ $t['capacity'] }}"
                        data-fee="{{ $t['fee'] }}" data-roomname="{{ $t['room_name'] }}"
                        data-available="{{ $t['available'] ? 1 : 0 }}"
                        style="left:{{ $t['pos_x'] }}%;top:{{ $t['pos_y'] }}%">
                    {{ $t['code'] }}<small>{{ $t['capacity'] }} kursi</small>
                </button>
            @endforeach
        </div>
        <p class="muted" style="font-size:.8rem;margin-bottom:0">Status diperbarui otomatis setiap 20 detik.</p>
    </div>

    <div class="card sticky-sum">
        <h3>Meja dipilih</h3>
        <div id="panelEmpty" class="muted">Klik meja berwarna hijau pada denah.</div>
        <form id="panel" method="POST" action="{{ route('reservation.table') }}" style="display:none">
            @csrf
            <input type="hidden" name="table_id" id="tableId">
            <p style="margin:0"><b id="pCode" style="font-size:1.4rem"></b></p>
            <p class="muted" style="margin:0" id="pRoom"></p>
            <p>Kapasitas: <b id="pCap"></b> orang<br>Biaya reservasi: <b id="pFee"></b></p>
            <button class="btn alt" style="width:100%">Pilih meja &amp; lanjut ke menu →</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const floor = document.getElementById('floor');
    const tabs = document.querySelectorAll('#roomTabs button');
    const panel = document.getElementById('panel');
    const empty = document.getElementById('panelEmpty');
    let currentRoom = tabs.length ? tabs[0].dataset.room : null;
    let selected = null;
    const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');

    function showRoom(id) {
        currentRoom = id;
        tabs.forEach(t => t.classList.toggle('on', t.dataset.room === id));
        floor.querySelectorAll('.tbl').forEach(b => b.style.display = b.dataset.room === id ? '' : 'none');
        clearSelection();
    }
    function clearSelection() {
        selected = null;
        floor.querySelectorAll('.tbl.selected').forEach(b => b.classList.remove('selected'));
        panel.style.display = 'none'; empty.style.display = '';
    }
    tabs.forEach(t => t.addEventListener('click', () => showRoom(t.dataset.room)));

    floor.addEventListener('click', e => {
        const b = e.target.closest('.tbl');
        if (!b || b.dataset.available !== '1') return;
        floor.querySelectorAll('.tbl.selected').forEach(x => x.classList.remove('selected'));
        b.classList.add('selected'); selected = b.dataset.id;
        document.getElementById('tableId').value = b.dataset.id;
        document.getElementById('pCode').textContent = b.dataset.code;
        document.getElementById('pRoom').textContent = b.dataset.roomname;
        document.getElementById('pCap').textContent = b.dataset.capacity;
        document.getElementById('pFee').textContent = Number(b.dataset.fee) ? rp(b.dataset.fee) : 'Gratis';
        panel.style.display = ''; empty.style.display = 'none';
    });

    // pembaruan status real-time
    const q = new URLSearchParams({ date: @json($draft['date']), time: @json($draft['time']), guests: @json($draft['guests']) });
    async function refresh() {
        try {
            const res = await fetch(@json(route('api.tables')) + '?' + q.toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            (await res.json()).forEach(t => {
                const b = floor.querySelector('.tbl[data-id="' + t.id + '"]');
                if (!b) return;
                b.className = 'tbl ' + t.shape + ' s-' + t.status + (t.too_small ? ' too-small' : '') + (String(t.id) === String(selected) ? ' selected' : '');
                b.dataset.available = t.available ? 1 : 0;
                if (String(t.id) === String(selected) && !t.available) clearSelection();
            });
        } catch (e) { /* abaikan gangguan jaringan sesaat */ }
    }
    setInterval(refresh, 20000);

    if (currentRoom) showRoom(currentRoom);
})();
</script>
@endpush
