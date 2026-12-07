<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KriteriaKetuntasan extends ModelDasar
{
    protected $table = 'kriteria_ketuntasan';

    protected $primaryKey = 'id_kriteria';

    protected $fillable = [
        'id_semester',
        'id_mata_pelajaran',
        'id_kelas',
        'nilai_kkm',
        'deskripsi',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'nilai_kkm' => 'decimal:2',
            'status_aktif' => 'boolean',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'id_semester', 'id_semester');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mata_pelajaran', 'id_mata_pelajaran');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }
}
