<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KomponenPenilaian extends ModelDasar
{
    protected $table = 'komponen_penilaian';

    protected $primaryKey = 'id_komponen_penilaian';

    protected $fillable = [
        'id_mata_pelajaran',
        'id_kelas',
        'id_semester',
        'id_jenis_penilaian',
        'bobot',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'decimal:2',
            'status_aktif' => 'boolean',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mata_pelajaran', 'id_mata_pelajaran');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'id_semester', 'id_semester');
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisPenilaian::class, 'id_jenis_penilaian', 'id_jenis_penilaian');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_komponen_penilaian', 'id_komponen_penilaian');
    }
}
