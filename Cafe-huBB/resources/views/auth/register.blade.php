@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="auth">
    <div class="card">
        <div class="logo">☕ CAFÉ HUB</div>
        <p class="center muted" style="margin-top:0">Buat akun pelanggan baru</p>

        <form method="POST" action="{{ route('register.post') }}">
            @csrf
            <label for="name">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name') }}" required>

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>

            <label for="phone">No. HP (opsional)</label>
            <input id="phone" name="phone" value="{{ old('phone') }}">

            <label for="password">Kata sandi (min. 8 karakter)</label>
            <input id="password" type="password" name="password" required>

            <label for="password_confirmation">Ulangi kata sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>

            <button class="btn" style="width:100%;margin-top:16px">Daftar</button>
        </form>
        <p class="center muted" style="margin-bottom:0">Sudah punya akun? <a href="{{ route('login') }}"><b>Masuk</b></a></p>
    </div>
</div>
@endsection
