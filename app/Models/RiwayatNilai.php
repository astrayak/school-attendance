<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatNilai extends ModelDasar
{
    protected $table = 'riwayat_nilai';

    protected $primaryKey = 'id_riwayat_nilai';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_nilai',
        'nilai_sebelumnya',
        'nilai_sesudahnya',
        'status_sebelumnya',
        'status_sesudahnya',
        'alasan_perubahan',
        'id_pengguna',
        'waktu_perubahan',
    ];

    protected function casts(): array
    {
        return [
            'nilai_sebelumnya' => 'decimal:2',
            'nilai_sesudahnya' => 'decimal:2',
            'waktu_perubahan' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function nilai(): BelongsTo
    {
        return $this->belongsTo(NilaiSiswa::class, 'id_nilai', 'id_nilai');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
