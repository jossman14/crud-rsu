<?php

namespace App;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class Pasien extends Model
{
    use Diaudit, SoftDeletes;

    public const JENIS_KELAMIN = ['pria' => 'Laki-laki', 'wanita' => 'Perempuan'];

    public const PENJAMIN = ['umum' => 'Umum', 'bpjs' => 'BPJS'];

    protected $table = 'pasien';

    // no_urut, kunci_antrean, dicek, dan dirawat hanya diisi oleh server.
    protected $fillable = [
        'nama_pasien', 'alamat_pasien', 'tgl_periksa', 'keluhan', 'id_dokter',
        'jenis_penjamin', 'obat', 'jenis_kelamin', 'no_hp', 'tgl_lahir',
    ];

    protected $hidden = ['kunci_antrean'];

    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'id_dokter')->withTrashed();
    }

    // Nama kolom lama: "keluhan" menyimpan id poliklinik.
    public function poli()
    {
        return $this->belongsTo(Poli::class, 'keluhan')->withTrashed();
    }

    /** Antrean satu hari, urut nomor. */
    public function scopeAntrean(Builder $query, ?string $tanggal = null): void
    {
        $query->where('tgl_periksa', $tanggal ?? today()->toDateString())
            ->orderByRaw('no_urut + 0')->orderBy('id');
    }

    public function scopeMenunggu(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('dicek', 0)->orWhereNull('dicek'));
    }

    /**
     * Simpan dengan nomor antrean berikutnya untuk tgl_periksa.
     * Batas unik kunci_antrean menolak nomor kembar; bila bentrok, hitung ulang.
     */
    public function simpanDenganNomor(): static
    {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                DB::transaction(function () {
                    // Termasuk yang dihapus: nomor yang sudah dibagikan tidak dipakai ulang.
                    $terakhir = static::withTrashed()->where('tgl_periksa', $this->tgl_periksa)
                        ->selectRaw('max(no_urut + 0) as terakhir')->value('terakhir');

                    $this->no_urut = (int) $terakhir + 1;
                    $this->kunci_antrean = "{$this->tgl_periksa}#{$this->no_urut}";
                    $this->save();
                }, 3);

                return $this;
            } catch (UniqueConstraintViolationException $e) {
                if ($percobaan >= 10) {
                    throw $e;
                }
            }
        }
    }
}
