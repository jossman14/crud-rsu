@extends('layouts.app')
@section('judul', 'Log audit')

@section('isi')
    <h1>Log audit</h1>
    <p class="redup">Siapa menambah, mengubah, atau menghapus data pasien, rawat inap, dan pembayaran. Isi datanya tidak disalin.</p>
    @if ($log->isEmpty())
        <p class="kosong">Belum ada catatan.</p>
    @else
        <table class="tabel">
            <caption class="sr">Catatan perubahan, terbaru dulu</caption>
            <thead><tr><th scope="col">Waktu</th><th scope="col">Pelaku</th><th scope="col">Tindakan</th><th scope="col">Data</th><th scope="col">Kolom</th></tr></thead>
            <tbody>
                @foreach ($log as $l)
                    <tr>
                        <td data-label="Waktu">{{ $l->created_at?->translatedFormat('j M Y H.i') }}</td>
                        <td data-label="Pelaku">{{ $l->user?->name ?? ($l->user_id ? "Akun #{$l->user_id}" : 'Pendaftaran publik') }}</td>
                        <td data-label="Tindakan">{{ ucfirst($l->aksi) }}</td>
                        <td data-label="Data">{{ $l->model }} #{{ $l->model_id }}</td>
                        <td data-label="Kolom">{{ $l->kolom ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $log->links() }}
    @endif
@endsection
