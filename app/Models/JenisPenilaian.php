<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisPenilaian extends ModelDasar
{
    protected $table = 'jenis_penilaian';

    protected $primaryKey = 'id_jenis_penilaian';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'urutan',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function komponen(): HasMany
    {
        return $this->hasMany(KomponenPenilaian::class, 'id_jenis_penilaian', 'id_jenis_penilaian');
    }
}
