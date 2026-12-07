<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RemedialNilai extends ModelDasar
{
    protected $table = 'remedial_nilai';

    protected $primaryKey = 'id_remedial';

    protected $fillable = [
        'id_nilai',
        'nilai_remedial',
        'tanggal_remedial',
        'catatan',
        'id_pengguna_pembuat',
    ];

    protected function casts(): array
    {
        return [
            'nilai_remedial' => 'decimal:2',
            'tanggal_remedial' => 'date',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function nilai(): BelongsTo
    {
        return $this->belongsTo(NilaiSiswa::class, 'id_nilai', 'id_nilai');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna_pembuat', 'id_pengguna');
    }
}
