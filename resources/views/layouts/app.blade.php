<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>@yield('judul') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta property="og:title" content="@yield('judul') · {{ config('app.name') }}">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <link rel="preload" href="{{ asset('fonts/atkinson-hyperlegible-next.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body>
<a class="lompat" href="#isi">Langsung ke isi</a>
<header class="kepala">
    <a class="merek" href="{{ auth()->check() ? url('/dash') : url('/') }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" width="28" height="28"><rect width="24" height="24" rx="5" fill="currentColor"/><path d="M10 5h4v5h5v4h-5v5h-4v-5H5v-4h5z" fill="var(--kepala)"/></svg>
        <span>{{ config('app.name') }}</span>
    </a>
    @auth
        <button type="button" class="tombol-menu" aria-expanded="false" aria-controls="menu" hidden>Menu</button>
        <nav id="menu" class="menu" aria-label="Utama">
            @php
                $menu = [
                    ['staf', 'dash', 'Ringkasan'],
                    ['pasien.lihat', 'daftar', 'Antrean'],
                    ['pasien.lihat', 'pasien', 'Pasien'],
                    ['inap', 'inap', 'Rawat inap'],
                    ['bayar', 'bayar', 'Pembayaran'],
                    ['staf', 'dokter', 'Dokter'],
                    ['staf', 'perawat', 'Perawat'],
                    ['staf', 'poli', 'Poli'],
                    ['staf', 'ruang', 'Ruang'],
                    ['staf', 'spesialisasi', 'Spesialisasi'],
                    ['staf', 'shift', 'Shift'],
                    ['akun', 'register', 'Akun'],
                    ['akun', 'log-audit', 'Log audit'],
                ];
            @endphp
            <ul>
                @foreach ($menu as [$hak, $path, $label])
                    @can($hak)
                        <li><a href="{{ url($path) }}" @if (request()->is($path, "$path/*") || ($path === 'daftar' && request()->is('daftar_*'))) aria-current="page" @endif>{{ $label }}</a></li>
                    @endcan
                @endforeach
            </ul>
            <form method="post" action="{{ route('logout') }}" class="keluar">
                @csrf
                <span>{{ auth()->user()->name }}</span>
                <button type="submit" class="tombol polos">Keluar</button>
            </form>
        </nav>
    @else
        <a class="tombol polos ke-masuk" href="{{ route('login') }}">Masuk petugas</a>
    @endauth
</header>
<main id="isi" tabindex="-1">
    @if (session('hasil'))
        <p class="pesan sukses" role="status"><strong>Berhasil:</strong> {{ session('hasil') }}</p>
    @endif
    @if ($errors->any())
        <div class="pesan galat" role="alert" tabindex="-1" data-fokus>
            <p><strong>Gagal:</strong> periksa kembali isian berikut.</p>
            <ul>
                @foreach ($errors->getMessages() as $nama => $daftarPesan)
                    <li><a href="#{{ $nama }}">{{ $daftarPesan[0] }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('isi')
</main>
</body>
</html>
