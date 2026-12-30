@extends('layouts.app')
@section('judul', 'Lupa sandi')

@section('isi')
    <div class="sempit">
        <h1>Lupa sandi</h1>
        <form class="formulir" method="post" action="{{ route('password.email') }}">
            @csrf
            @include('partials.isian', ['nama' => 'email', 'label' => 'Email', 'jenis' => 'email', 'isian' => ['autocomplete' => 'username']])
            <div class="aksi"><button class="tombol utama">Kirim tautan</button><a class="tombol" href="{{ route('login') }}">Batal</a></div>
        </form>
    </div>
@endsection
