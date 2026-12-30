@extends('layouts.app')
@section('judul', $judul)

@php
    $tampil = function ($baris, $nama, $k) {
        $nilai = isset($k['tampil']) ? $k['tampil']($baris) : (isset($k['opsi']) ? ($k['opsi'][$baris->$nama] ?? $baris->$nama) : $baris->$nama);
        return filled($nilai) ? $nilai : '—';
    };
    $kolomTabel = array_filter($kolom, fn ($k) => $k['tabel'] ?? true);
    $bolehTambah = Route::has("$rute.create") && auth()->user()->can(match ($rute) {
        'pasien', 'daftar' => 'antrean.daftar', 'inap', 'bayar' => $rute, default => 'master.kelola' });
    $bolehUbah = auth()->user()->can(match ($rute) { 'pasien', 'daftar' => 'pasien.ubah', 'inap', 'bayar' => $rute, default => 'master.kelola' });
    $bolehHapus = auth()->user()->can(match ($rute) { 'pasien' => 'pasien.hapus', 'inap', 'bayar' => $rute, default => 'master.kelola' });
@endphp

@section('isi')
    <div class="judul-halaman">
        <h1>{{ $judul }}</h1>
        @if ($bolehTambah)
            <a class="tombol utama" href="{{ route("$rute.create") }}">Tambah</a>
        @endif
    </div>

    @if ($bisaCari)
        <form class="cari" method="get" role="search">
            <label for="q" class="sr">Cari {{ Str::lower($judul) }}</label>
            <input type="search" id="q" name="q" value="{{ $cari }}" placeholder="Cari…">
            <button class="tombol">Cari</button>
        </form>
    @endif

    @if ($daftar->isEmpty())
        <div class="kosong">
            <p>{{ $cari !== '' ? "Tidak ada yang cocok dengan “{$cari}”." : 'Belum ada data.' }}</p>
            @if ($cari !== '')
                <a href="{{ route("$rute.index") }}">Tampilkan semua</a>
            @elseif ($bolehTambah)
                <a href="{{ route("$rute.create") }}">Tambah data pertama</a>
            @endif
        </div>
    @else
        <table class="tabel">
            <caption class="sr">{{ $judul }}, {{ $daftar->total() }} baris</caption>
            <thead>
                <tr>
                    @foreach ($kolomTabel as $k)
                        <th scope="col">{{ $k['label'] }}</th>
                    @endforeach
                    <th scope="col">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($daftar as $baris)
                    <tr>
                        @foreach ($kolomTabel as $nama => $k)
                            <td data-label="{{ $k['label'] }}">{{ $tampil($baris, $nama, $k) }}</td>
                        @endforeach
                        <td class="tindakan">
                            <a href="{{ route("$rute.show", $baris->id) }}">Detail<span class="sr"> baris {{ $loop->iteration }}</span></a>
                            @if ($bolehUbah)
                                <a href="{{ route("$rute.edit", $baris->id) }}">Ubah<span class="sr"> baris {{ $loop->iteration }}</span></a>
                            @endif
                            @if ($bolehHapus)
                                <form method="post" action="{{ route("$rute.destroy", $baris->id) }}" data-konfirmasi="Hapus baris ini?">
                                    @csrf @method('delete')
                                    <button class="tautan bahaya">Hapus<span class="sr"> baris {{ $loop->iteration }}</span></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $daftar->links() }}
    @endif
@endsection
