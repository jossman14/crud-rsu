<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $judul }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="sempit">
    <h1>{{ $judul }}</h1>
    <p>{{ $isi }}</p>
    <p><a class="tombol utama" href="{{ url('/') }}">Ke halaman depan</a></p>
</main>
</body>
</html>
