<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KunciNilai extends ModelDasar
{
    protected $table = 'kunci_nilai';

    protected $primaryKey = 'id_kunci_nilai';

    protected $fillable = [
        'id_semester',
        'terkunci',
        'id_pengguna_terakhir',
        'terkunci_pada',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'terkunci' => 'boolean',
            'terkunci_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'id_semester', 'id_semester');
    }

    public function penggunaTerakhir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna_terakhir', 'id_pengguna');
    }
}
