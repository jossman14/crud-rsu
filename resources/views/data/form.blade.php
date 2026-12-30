@extends('layouts.app')
@section('judul', ($data->exists ? 'Ubah ' : 'Tambah ').Str::lower($judul))

@section('isi')
    <h1>{{ $data->exists ? 'Ubah' : 'Tambah' }} {{ Str::lower($judul) }}</h1>

    <form class="formulir" method="post" action="{{ $data->exists ? route("$rute.update", $data->id) : route("$rute.store") }}">
        @csrf
        @if ($data->exists)
            @method('put')
        @endif

        @foreach ($kolom as $nama => $k)
            @continue($k['baca'] ?? false)
            @include('partials.isian', [
                'nama' => $nama,
                'label' => $k['label'],
                'jenis' => $k['jenis'] ?? 'text',
                'nilai' => $data->exists ? $data->$nama : ($k['awal'] ?? ''),
                'opsi' => value($k['opsi'] ?? []),
                'isian' => $k['isian'] ?? [],
                'wajib' => ! in_array('nullable', $k['aturan']),
            ])
        @endforeach

        <div class="aksi">
            <button class="tombol utama">Simpan</button>
            <a class="tombol" href="{{ route("$rute.index") }}">Batal</a>
        </div>
    </form>
@endsection
