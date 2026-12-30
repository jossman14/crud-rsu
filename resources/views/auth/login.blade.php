@extends('layouts.app')
@section('judul', 'Masuk petugas')

@section('isi')
    <div class="sempit">
        <h1>Masuk petugas</h1>
        <form class="formulir" method="post" action="{{ route('login') }}">
            @csrf
            @include('partials.isian', ['nama' => 'email', 'label' => 'Email', 'jenis' => 'email', 'isian' => ['autocomplete' => 'username']])
            @include('partials.isian', ['nama' => 'password', 'label' => 'Sandi', 'jenis' => 'password', 'isian' => ['autocomplete' => 'current-password']])
            <label class="centang"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
            <div class="aksi"><button class="tombol utama">Masuk</button></div>
        </form>
        <p><a href="{{ route('password.request') }}">Lupa sandi?</a></p>
    </div>
@endsection
