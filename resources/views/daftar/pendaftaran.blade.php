@extends('layouts.app')
@section('judul', 'Ambil nomor antrean')

@section('isi')
    @php
        $dilayani = $antrean->firstWhere('status', 'dilayani');
        $label = ['dilayani' => 'Dilayani', 'menunggu' => 'Menunggu', 'selesai' => 'Selesai'];
    @endphp
    <div class="publik">
        <section class="kini" aria-labelledby="judul-kini" data-segar="kini" aria-live="polite">
            <h2 id="judul-kini">Sedang dilayani</h2>
            <p class="nomor-besar">{{ $dilayani->nomor ?? '—' }}</p>
            <p>{{ $dilayani->poli ?? ($antrean->isEmpty() ? 'Belum ada antrean hari ini' : 'Semua sudah dilayani') }}</p>
        </section>

        <section class="pendaftaran" aria-labelledby="judul-daftar">
            <h1 id="judul-daftar">Ambil nomor antrean</h1>
            <p class="redup">Isi sesuai kartu identitas. Data diri hanya dapat dilihat petugas.</p>

            @if ($poli->isEmpty() || $dokter->isEmpty())
                <p class="kosong">Pendaftaran mandiri belum dibuka. Silakan daftar di loket.</p>
            @else
                <form class="formulir" method="post" action="{{ url('pendaftaran') }}" data-sekali>
                    @csrf
                    @include('partials.isian', ['nama' => 'nama_pasien', 'label' => 'Nama lengkap', 'isian' => ['autocomplete' => 'name', 'maxlength' => 100]])
                    <div class="dua">
                        @include('partials.isian', ['nama' => 'tgl_lahir', 'label' => 'Tanggal lahir', 'jenis' => 'date', 'isian' => ['autocomplete' => 'bday', 'max' => today()->toDateString()]])
                        @include('partials.isian', ['nama' => 'jenis_kelamin', 'label' => 'Jenis kelamin', 'jenis' => 'select', 'opsi' => App\Pasien::JENIS_KELAMIN])
                    </div>
                    @include('partials.isian', ['nama' => 'alamat_pasien', 'label' => 'Alamat', 'bantuan' => 'Kecamatan dan kota/kabupaten sudah cukup.', 'isian' => ['autocomplete' => 'street-address', 'maxlength' => 255]])
                    @include('partials.isian', ['nama' => 'no_hp', 'label' => 'Nomor HP', 'jenis' => 'tel', 'isian' => ['autocomplete' => 'tel', 'inputmode' => 'tel', 'maxlength' => 20]])
                    <div class="dua">
                        @include('partials.isian', ['nama' => 'keluhan', 'label' => 'Poliklinik', 'jenis' => 'select', 'opsi' => $poli])
                        @include('partials.isian', ['nama' => 'id_dokter', 'label' => 'Dokter', 'jenis' => 'select', 'opsi' => $dokter])
                    </div>
                    <div class="dua">
                        @include('partials.isian', ['nama' => 'tgl_periksa', 'label' => 'Tanggal periksa', 'jenis' => 'date', 'nilai' => today()->toDateString(), 'isian' => ['min' => today()->toDateString(), 'max' => today()->addDays(App\Http\Controllers\PublikController::HARI_KE_DEPAN)->toDateString()]])
                        @include('partials.isian', ['nama' => 'jenis_penjamin', 'label' => 'Penjamin', 'jenis' => 'select', 'opsi' => App\Pasien::PENJAMIN])
                    </div>
                    <div class="aksi">
                        <button class="tombol utama besar">Ambil nomor antrean</button>
                    </div>
                </form>
            @endif
        </section>

        <section class="papan" aria-labelledby="judul-papan" data-segar="papan">
            <h2 id="judul-papan">Antrean {{ now()->translatedFormat('j F Y') }}</h2>
            @if ($antrean->isEmpty())
                <p class="kosong">Belum ada yang mendaftar hari ini.</p>
            @else
                <table>
                    <caption class="sr">Nomor antrean, poliklinik, dan status</caption>
                    <thead><tr><th scope="col">No.</th><th scope="col">Poli</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @foreach ($antrean as $a)
                            <tr>
                                <td class="nomor">{{ $a->nomor ?? '—' }}</td>
                                <td>{{ $a->poli ?? '—' }}</td>
                                <td><span class="status {{ $a->status }}">{{ $label[$a->status] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
@endsection
