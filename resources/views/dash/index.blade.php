@extends('layouts.app')
@section('judul', 'Ringkasan')

@section('isi')
    <div class="judul-halaman">
        <div>
            <h1>Ringkasan</h1>
            <p class="redup">{{ now()->translatedFormat('l, j F Y') }}</p>
        </div>
    </div>

    <dl class="angka lebar">
        @foreach ($angka as $label => $nilai)
            <div><dt>{{ $label }}</dt><dd>{{ number_format($nilai, 0, ',', '.') }}</dd></div>
        @endforeach
        @if ($pendapatan !== null)
            <div class="penuh"><dt>Total pembayaran</dt><dd>Rp {{ number_format($pendapatan, 0, ',', '.') }}</dd></div>
        @endif
    </dl>

    <div class="rekap">
        @foreach (['Antrean per poli hari ini' => $poli, 'Antrean per dokter hari ini' => $dokter, 'Ruang per gedung' => $gedung] as $judulRekap => $isiRekap)
            <section>
                <h2>{{ $judulRekap }}</h2>
                @forelse ($isiRekap as $nama => $jumlah)
                    <div class="batang">
                        <span>{{ $nama }}</span><strong>{{ $jumlah }}</strong>
                        <meter min="0" max="{{ $isiRekap->max() }}" value="{{ $jumlah }}" aria-hidden="true"></meter>
                    </div>
                @empty
                    <p class="redup">Belum ada data.</p>
                @endforelse
            </section>
        @endforeach
    </div>
@endsection
