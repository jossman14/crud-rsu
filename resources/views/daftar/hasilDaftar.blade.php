@extends('layouts.app')
@section('judul', 'Nomor antrean Anda')

@section('isi')
    <article class="tiket">
        <h1>Nomor antrean Anda</h1>
        <p class="nomor-besar">{{ $pasien->no_urut }}</p>
        <dl>
            <div><dt>Tanggal periksa</dt><dd>{{ \Carbon\Carbon::parse($pasien->tgl_periksa)->translatedFormat('l, j F Y') }}</dd></div>
            <div><dt>Poliklinik</dt><dd>{{ $pasien->poli?->nama_poli }}</dd></div>
            <div><dt>Dokter</dt><dd>{{ $pasien->dokter?->nama_dokter }}</dd></div>
        </dl>
        <p>Tunjukkan nomor ini di loket. Simpan dengan tangkapan layar bila perlu.</p>
    </article>
    <div class="aksi tengah">
        <button type="button" class="tombol" data-cetak hidden>Cetak</button>
        <a class="tombol utama" href="{{ url('/') }}">Lihat antrean</a>
    </div>
@endsection
