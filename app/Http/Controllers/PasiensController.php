<?php

namespace App\Http\Controllers;

use App\Dokter;
use App\Pasien;
use App\Poli;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PasiensController extends DataController
{
    protected string $model = Pasien::class;

    protected string $rute = 'pasien';

    protected string $judul = 'Data pasien';

    protected array $cari = ['nama_pasien', 'no_hp', 'alamat_pasien'];

    protected array $relasi = ['poli', 'dokter'];

    /** Aturan data diri dan kunjungan, dipakai juga oleh pendaftaran publik. */
    public static function aturanPasien(array $tanggalPeriksa = ['after_or_equal:today']): array
    {
        return [
            'nama_pasien' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(array_keys(Pasien::JENIS_KELAMIN))],
            'alamat_pasien' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'regex:/^[0-9+][0-9 -]{7,19}$/'],
            'tgl_periksa' => ['required', 'date_format:Y-m-d', ...$tanggalPeriksa],
            'keluhan' => ['required', Rule::exists('poli', 'id')->withoutTrashed()],
            'id_dokter' => ['required', Rule::exists('dokter', 'id')->withoutTrashed()],
            'jenis_penjamin' => ['required', Rule::in(array_keys(Pasien::PENJAMIN))],
        ];
    }

    protected function kolom(?Model $data = null): array
    {
        // Tanggal lama boleh tetap saat data diubah; data baru tidak boleh mundur.
        $aturan = self::aturanPasien($data ? [] : ['after_or_equal:today']);

        // Poli/dokter yang sudah dihapus tetap sah untuk kunjungan yang sudah memakainya.
        if ($data) {
            $aturan['keluhan'] = self::rujukan($data, 'keluhan', 'poli');
            $aturan['id_dokter'] = self::rujukan($data, 'id_dokter', 'dokter');
        }

        $poli = Poli::orderBy('nama_poli')->pluck('nama_poli', 'id')->all();
        $dokter = Dokter::orderBy('nama_dokter')->pluck('nama_dokter', 'id')->all();
        if ($data?->poli) {
            $poli[$data->poli->id] = $data->poli->nama_poli;
        }
        if ($data?->dokter) {
            $dokter[$data->dokter->id] = $data->dokter->nama_dokter;
        }

        $kolom = [
            'no_urut' => ['label' => 'No. antrean', 'baca' => true],
            'nama_pasien' => ['label' => 'Nama lengkap', 'isian' => ['autocomplete' => 'off']],
            'tgl_lahir' => ['label' => 'Tanggal lahir', 'jenis' => 'date', 'tabel' => false, 'tampil' => fn ($p) => self::tanggal($p->tgl_lahir)],
            'jenis_kelamin' => ['label' => 'Jenis kelamin', 'jenis' => 'select', 'opsi' => Pasien::JENIS_KELAMIN, 'tabel' => false],
            'alamat_pasien' => ['label' => 'Alamat', 'tabel' => false],
            'no_hp' => ['label' => 'No. HP', 'jenis' => 'tel', 'tabel' => false],
            'tgl_periksa' => ['label' => 'Tanggal periksa', 'jenis' => 'date', 'awal' => today()->toDateString(), 'tampil' => fn ($p) => self::tanggal($p->tgl_periksa)],
            'keluhan' => ['label' => 'Poliklinik', 'jenis' => 'select', 'opsi' => $poli, 'tampil' => fn ($p) => $p->poli?->nama_poli],
            'id_dokter' => ['label' => 'Dokter', 'jenis' => 'select', 'opsi' => $dokter, 'tampil' => fn ($p) => $p->dokter?->nama_dokter],
            'jenis_penjamin' => ['label' => 'Penjamin', 'jenis' => 'select', 'opsi' => Pasien::PENJAMIN],
        ];

        if (Gate::allows('rekam')) {
            $kolom['obat'] = ['label' => 'Obat', 'jenis' => 'textarea', 'tabel' => false];
            $aturan['obat'] = ['nullable', 'string', 'max:255'];
        }

        foreach ($aturan as $nama => $isi) {
            $kolom[$nama]['aturan'] = $isi;
        }

        return $kolom;
    }

    /** Catatan obat tidak keluar lewat API untuk peran tanpa hak rekam. */
    protected function saring($data)
    {
        $data = parent::saring($data);

        return Gate::allows('rekam') ? $data : $data->makeHidden('obat');
    }

    /** Data lama boleh berisi tanggal bebas; hanya format Y-m-d yang diubah tampilannya. */
    private static function tanggal(?string $nilai): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $nilai) ? Carbon::parse($nilai)->translatedFormat('j M Y') : $nilai;
    }

    protected function simpan(Model $data, array $isi): Model
    {
        $data->fill($isi);

        // Nomor baru untuk pendaftaran baru atau pindah tanggal periksa.
        if (! $data->exists || $data->isDirty('tgl_periksa')) {
            return $data->simpanDenganNomor();
        }

        $data->save();

        return $data;
    }
}
