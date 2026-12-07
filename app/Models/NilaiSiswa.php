<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NilaiSiswa extends ModelDasar
{
    public const STATUS_BELUM = 'belum';

    public const STATUS_DINILAI = 'dinilai';

    public const STATUS_TIDAK_MENGIKUTI = 'tidak_mengikuti';

    public const STATUS_REMEDIAL = 'remedial';

    public const STATUS = [
        self::STATUS_BELUM => 'Belum dinilai',
        self::STATUS_DINILAI => 'Sudah dinilai',
        self::STATUS_TIDAK_MENGIKUTI => 'Tidak mengikuti',
        self::STATUS_REMEDIAL => 'Remedial',
    ];

    protected $table = 'nilai_siswa';

    protected $primaryKey = 'id_nilai';

    protected $fillable = [
        'id_penilaian',
        'id_siswa',
        'nilai',
        'status_nilai',
        'catatan',
        'id_pengguna_penilai',
        'dinilai_pada',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'dinilai_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(Penilaian::class, 'id_penilaian', 'id_penilaian');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna_penilai', 'id_pengguna');
    }

    public function remedial(): HasMany
    {
        return $this->hasMany(RemedialNilai::class, 'id_nilai', 'id_nilai')->orderBy('id_remedial');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatNilai::class, 'id_nilai', 'id_nilai')->orderByDesc('waktu_perubahan');
    }
}
