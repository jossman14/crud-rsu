@extends('layouts.app')
@section('judul', 'Antrean hari ini')

@section('isi')
    <div class="judul-halaman">
        <div>
            <h1>Antrean hari ini</h1>
            <p class="redup">{{ now()->translatedFormat('l, j F Y') }}</p>
        </div>
        @can('antrean.daftar')
            <a class="tombol utama" href="{{ route('daftar.create') }}">Daftarkan pasien</a>
        @endcan
    </div>

    <section class="loket" aria-labelledby="judul-loket">
        <h2 id="judul-loket">Sedang dilayani</h2>
        <div>
            @if ($sekarang)
                <p class="nomor-besar">{{ $sekarang->no_urut ?? '—' }}</p>
                <p><strong>{{ $sekarang->nama_pasien }}</strong><br>{{ $sekarang->poli?->nama_poli }} · {{ $sekarang->dokter?->nama_dokter }}</p>
            @else
                <p class="nomor-besar redup">—</p>
                <p>{{ $total ? 'Semua antrean hari ini sudah dilayani.' : 'Belum ada antrean hari ini.' }}</p>
            @endif
        </div>
        <div class="loket-samping">
            <dl class="angka">
                <div><dt>Menunggu</dt><dd>{{ $sisa }}</dd></div>
                <div><dt>Total</dt><dd>{{ $total }}</dd></div>
            </dl>
            @if ($sekarang)
                {{-- Hanya nomor dan poli yang dibacakan; nama dan alamat tidak. --}}
                <button type="button" class="tombol" data-panggil="Nomor antrean {{ $sekarang->no_urut }}, silakan menuju {{ $sekarang->poli?->nama_poli }}" hidden>Panggil dengan suara</button>
                <form method="post" action="{{ url('daftar_aktif/'.$sekarang->id) }}" data-konfirmasi="Tandai antrean nomor {{ $sekarang->no_urut }} selesai?">
                    @csrf @method('patch')
                    <button class="tombol utama">Selesai, lanjut berikutnya</button>
                </form>
            @endif
        </div>
    </section>

    <nav class="tab" aria-label="Saring antrean">
        @foreach (['semua' => ['daftar', 'Semua'], 'aktif' => ['daftar_aktif', 'Menunggu'], 'selesai' => ['daftar_selesai', 'Selesai']] as $kunci => [$path, $label])
            <a href="{{ url($path) }}" @if ($tab === $kunci) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($daftar->isEmpty())
        <p class="kosong">{{ $tab === 'selesai' ? 'Belum ada antrean yang selesai.' : 'Tidak ada antrean di daftar ini.' }}</p>
    @else
        <table class="tabel">
            <caption class="sr">Daftar antrean</caption>
            <thead>
                <tr><th scope="col">No.</th><th scope="col">Nama</th><th scope="col">Poli</th><th scope="col">Dokter</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr>
            </thead>
            <tbody>
                @foreach ($daftar as $p)
                    @php $status = $p->dicek ? 'selesai' : ($sekarang?->id === $p->id ? 'dilayani' : 'menunggu'); @endphp
                    <tr>
                        <td data-label="No." class="nomor">{{ $p->no_urut ?? '—' }}</td>
                        <td data-label="Nama">{{ $p->nama_pasien }}</td>
                        <td data-label="Poli">{{ $p->poli?->nama_poli ?? '—' }}</td>
                        <td data-label="Dokter">{{ $p->dokter?->nama_dokter ?? '—' }}</td>
                        <td data-label="Status"><span class="status {{ $status }}">{{ ucfirst($status) }}</span></td>
                        <td class="tindakan">
                            <a href="{{ route('daftar.show', $p->id) }}">Detail<span class="sr"> nomor {{ $p->no_urut }}</span></a>
                            @can('pasien.ubah')
                                <a href="{{ route('daftar.edit', $p->id) }}">Ubah<span class="sr"> nomor {{ $p->no_urut }}</span></a>
                            @endcan
                            @can('antrean.daftar')
                                @unless ($p->dicek)
                                    <form method="post" action="{{ route('daftar.destroy', $p->id) }}" data-konfirmasi="Batalkan antrean nomor {{ $p->no_urut }}?">
                                        @csrf @method('delete')
                                        <button class="tautan bahaya">Batalkan<span class="sr"> nomor {{ $p->no_urut }}</span></button>
                                    </form>
                                @endunless
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
