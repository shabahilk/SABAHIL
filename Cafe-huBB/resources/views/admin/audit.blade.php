@extends('layouts.app')
@section('title', 'Audit Perubahan')
@section('content')
<h1>Audit perubahan status</h1>
<div class="card">
    <div class="table-wrap">
    <table>
        <tr><th>Waktu</th><th>Petugas</th><th>Entitas</th><th>Aksi</th><th>Status baru</th></tr>
        @forelse($logs as $l)
            <tr>
                <td>{{ $l->created_at->format('d M Y H:i:s') }}</td>
                <td>{{ $l->actor->name ?? '(sistem)' }}</td>
                <td>{{ $l->entity_type }} #{{ $l->entity_id }}</td>
                <td>{{ $l->action }}</td>
                <td>{{ $l->new_status }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="center muted">Belum ada catatan.</td></tr>
        @endforelse
    </table>
    </div>
    <div style="margin-top:12px">{{ $logs->links('partials.pagination') }}</div>
</div>
@endsection
