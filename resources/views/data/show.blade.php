@extends('layouts.app')
@section('judul', 'Detail '.Str::lower($judul))

@section('isi')
    <h1>Detail {{ Str::lower($judul) }}</h1>

    <dl class="rincian">
        @foreach ($kolom as $nama => $k)
            @php
                $nilai = isset($k['tampil']) ? $k['tampil']($data) : (isset($k['opsi']) ? ($k['opsi'][$data->$nama] ?? $data->$nama) : $data->$nama);
            @endphp
            <div>
                <dt>{{ $k['label'] }}</dt>
                <dd>{{ filled($nilai) ? $nilai : '—' }}</dd>
            </div>
        @endforeach
        <div>
            <dt>Terakhir diubah</dt>
            <dd>{{ $data->updated_at?->translatedFormat('j F Y, H.i') ?? '—' }}</dd>
        </div>
    </dl>

    <div class="aksi">
        <a class="tombol" href="{{ route("$rute.index") }}">Kembali</a>
    </div>
@endsection
