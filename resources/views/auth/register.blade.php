@extends('layouts.app')
@section('judul', 'Akun staf')

@section('isi')
    <h1>Akun staf</h1>
    <table class="tabel">
        <caption class="sr">Daftar akun</caption>
        <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran</th></tr></thead>
        <tbody>
            @foreach ($akun as $a)
                <tr>
                    <td data-label="Nama">{{ $a->name }}</td>
                    <td data-label="Email">{{ $a->email }}</td>
                    <td data-label="Peran">{{ $a->roles->map(fn ($r) => App\User::PERAN[$r->name] ?? "{$r->name} (tanpa akses)")->join(', ') ?: 'Tanpa akses' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="redup">Ganti peran atau sandi akun lama lewat server: <code>php artisan akun:peran</code> dan <code>akun:sandi</code>.</p>

    <h2>Tambah akun</h2>
    <form class="formulir" method="post" action="{{ route('register') }}" autocomplete="off">
        @csrf
        @include('partials.isian', ['nama' => 'name', 'label' => 'Nama'])
        @include('partials.isian', ['nama' => 'email', 'label' => 'Email', 'jenis' => 'email'])
        @include('partials.isian', ['nama' => 'peran', 'label' => 'Peran', 'jenis' => 'select', 'opsi' => App\User::PERAN])
        @include('partials.isian', ['nama' => 'password', 'label' => 'Sandi', 'jenis' => 'password', 'bantuan' => 'Minimal 10 karakter.', 'isian' => ['autocomplete' => 'new-password']])
        @include('partials.isian', ['nama' => 'password_confirmation', 'label' => 'Ulangi sandi', 'jenis' => 'password', 'isian' => ['autocomplete' => 'new-password']])
        <div class="aksi"><button class="tombol utama">Buat akun</button></div>
    </form>
@endsection
