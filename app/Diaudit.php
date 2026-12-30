<?php

namespace App;

/** Catat siapa yang membuat, mengubah, atau menghapus baris. Nilai kolom tidak disalin. */
trait Diaudit
{
    protected static function bootDiaudit(): void
    {
        static::created(fn ($model) => LogAudit::catat('tambah', $model));
        static::updated(fn ($model) => LogAudit::catat('ubah', $model, array_keys($model->getChanges())));
        static::deleted(fn ($model) => LogAudit::catat('hapus', $model));
    }
}
