<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

// Dipakai sebagai daftar spesialisasi dokter.
class Penyakit extends Model
{
    protected $table = 'penyakit';

    protected $fillable = ['nama_penyakit'];

    public function dokter()
    {
        return $this->hasMany(Dokter::class, 'spesialisasi_dokter_id');
    }
}
