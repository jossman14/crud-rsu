<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LogAudit extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'log_audit';

    protected $fillable = ['user_id', 'aksi', 'model', 'model_id', 'kolom', 'ip'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function catat(string $aksi, Model $model, array $kolom = []): void
    {
        static::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'model' => class_basename($model),
            'model_id' => $model->getKey(),
            'kolom' => implode(', ', array_diff($kolom, ['updated_at'])) ?: null,
            'ip' => request()->ip(),
        ]);
    }
}
