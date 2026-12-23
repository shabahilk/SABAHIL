<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CAFÉ HUB') · CAFÉ HUB</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>
    <nav class="nav">
        <div class="container">
            <a class="brand" href="{{ auth()->check() ? auth()->user()->homeRoute() : route('home') }}">CAFÉ
                <span>HUB</span></a>
            <div class="links">
                @auth
                    @if (auth()->user()->isCustomer())
                        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a>
                        <a href="{{ route('reservation.create') }}"
                            class="{{ request()->routeIs('reservation.create', 'reservation.denah', 'reservation.menu', 'reservation.payment') ? 'active' : '' }}">Reservasi</a>
                        <a href="{{ route('reservation.history') }}"
                            class="{{ request()->routeIs('reservation.history', 'reservation.show') ? 'active' : '' }}">Riwayat</a>
                    @elseif(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                            class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                        <a href="{{ route('admin.reservations') }}"
                            class="{{ request()->routeIs('admin.reservations*') ? 'active' : '' }}">Reservasi</a>
                        <a href="{{ route('admin.spaces') }}"
                            class="{{ request()->routeIs('admin.spaces') ? 'active' : '' }}">Ruangan &amp; Meja</a>
                        <a href="{{ route('admin.menus') }}"
                            class="{{ request()->routeIs('admin.menus') ? 'active' : '' }}">Menu</a>
                        <a href="{{ route('admin.audit') }}"
                            class="{{ request()->routeIs('admin.audit') ? 'active' : '' }}">Audit</a>
                    @else
                        <a href="{{ route('owner.dashboard') }}" class="active">Laporan</a>
                    @endif
                @endauth
            </div>
            <div class="spacer"></div>
            @auth
                <span class="pill">{{ auth()->user()->name }} · {{ auth()->user()->roleLabel() }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="btn sm ghost" style="color:#fff;border-color:#fff">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}">Masuk</a>
                <a class="btn sm alt" href="{{ route('register') }}">Daftar</a>
            @endauth
        </div>
    </nav>

    <main>
        <div class="container">
            @if (session('success'))
                <div class="alert success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert error">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert error">
                    <ul>
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <div class="footer">© {{ date('Y') }} CAFÉ HUB · Sistem Reservasi Cafe &amp; Manajemen Layout Meja</div>
    @stack('scripts')
</body>

</html>
