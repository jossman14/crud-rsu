<?php

namespace App\Http\Controllers;

use App\Inap;
use App\Pasien;
use App\Ruang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InapsController extends DataController
{
    protected string $model = Inap::class;

    protected string $rute = 'inap';

    protected string $judul = 'Rawat inap';

    protected array $relasi = ['pasien', 'ruang'];

    protected function kolom(?Model $data = null): array
    {
        // Formulir hanya menawarkan ruang kosong dan pasien yang belum dirawat.
        $lain = fn (string $kolom) => Inap::when($data, fn ($q) => $q->whereKeyNot($data->id))->pluck($kolom);

        return [
            'id_pasien' => [
                'label' => 'Pasien', 'jenis' => 'select',
                'opsi' => fn () => Pasien::whereNotIn('id', $lain('id_pasien'))->latest('id')->get()
                    ->mapWithKeys(fn ($p) => [$p->id => "{$p->nama_pasien} (lahir {$p->tgl_lahir})"])->all(),
                'tampil' => fn ($i) => $i->pasien?->nama_pasien,
                'aturan' => self::rujukan($data, 'id_pasien', 'pasien'),
            ],
            'id_ruang' => [
                'label' => 'Ruang', 'jenis' => 'select',
                'opsi' => fn () => Ruang::whereNotIn('id', $lain('id_ruang'))->orderBy('nama_ruang')->get()
                    ->mapWithKeys(fn ($r) => [$r->id => "{$r->nama_ruang} ({$r->nama_gedung})"])->all(),
                'tampil' => fn ($i) => $i->ruang?->nama_ruang,
                'aturan' => self::rujukan($data, 'id_ruang', 'ruang'),
            ],
        ];
    }

    protected function simpan(Model $data, array $isi): Model
    {
        DB::transaction(function () use ($data, $isi) {
            $lama = [$data->id_pasien, $data->id_ruang];
            $data->fill($isi);

            // Kunci baris ruang lalu periksa, agar dua petugas tidak mengisi ruang yang sama.
            Ruang::whereKey($data->id_ruang)->lockForUpdate()->first();
            foreach (['id_pasien' => 'Pasien ini sedang dirawat inap.', 'id_ruang' => 'Ruang ini sedang terisi.'] as $kolom => $pesan) {
                if (Inap::whereKeyNot($data->id ?? 0)->where($kolom, $data->$kolom)->exists()) {
                    throw ValidationException::withMessages([$kolom => $pesan]);
                }
            }

            $data->save();
            $this->selaraskan([$lama[0], $data->id_pasien], [$lama[1], $data->id_ruang]);
        });

        return $data;
    }

    protected function hapus(Model $data): void
    {
        $data->delete();
        $this->selaraskan([$data->id_pasien], [$data->id_ruang]);
    }

    /** Tanda dirawat/terpakai dihitung dari baris rawat inap, bukan dibalik-balik. */
    private function selaraskan(array $pasien, array $ruang): void
    {
        foreach (array_unique(array_filter($pasien)) as $id) {
            DB::table('pasien')->where('id', $id)->update(['dirawat' => Inap::where('id_pasien', $id)->exists()]);
        }
        foreach (array_unique(array_filter($ruang)) as $id) {
            DB::table('ruang')->where('id', $id)->update(['terpakai' => Inap::where('id_ruang', $id)->exists()]);
        }
    }
}
