@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="auth">
    <div class="card">
        <div class="logo">☕ CAFÉ HUB</div>
        <p class="center muted" style="margin-top:0">Masuk untuk melanjutkan reservasi atau mengelola café</p>

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Masukkan alamat email..." required autofocus>

            <label for="password">Kata Sandi</label>
            <input id="password" type="password" name="password" placeholder="Kata sandi" required>

            <label class="check" style="margin:12px 0"><input type="checkbox" name="remember" value="1"> Ingat saya</label>

            <button class="btn" style="width:100%">Masuk Sekarang</button>
        </form>
        <p class="center muted" style="margin-bottom:0">Belum punya akun? <a href="{{ route('register') }}"><b>Buat akun pelanggan</b></a></p>
    </div>
    <p class="center muted" style="font-size:.8rem">Akun contoh (setelah <code>db:seed</code>):<br>
        admin@cafehub.test · owner@cafehub.test · pelanggan@cafehub.test<br>kata sandi: <b>password123</b></p>
</div>
@endsection
