@extends('layouts.app')
@section('judul', 'Sandi baru')

@section('isi')
    <div class="sempit">
        <h1>Sandi baru</h1>
        <form class="formulir" method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @include('partials.isian', ['nama' => 'email', 'label' => 'Email', 'jenis' => 'email', 'nilai' => $email, 'isian' => ['autocomplete' => 'username']])
            @include('partials.isian', ['nama' => 'password', 'label' => 'Sandi baru', 'jenis' => 'password', 'bantuan' => 'Minimal 10 karakter.', 'isian' => ['autocomplete' => 'new-password']])
            @include('partials.isian', ['nama' => 'password_confirmation', 'label' => 'Ulangi sandi', 'jenis' => 'password', 'isian' => ['autocomplete' => 'new-password']])
            <div class="aksi"><button class="tombol utama">Simpan sandi</button></div>
        </form>
    </div>
@endsection
