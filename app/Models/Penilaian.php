<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penilaian extends ModelDasar
{
    public const STATUS_DRAF = 'draf';

    public const STATUS_BERLANGSUNG = 'berlangsung';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_ARSIP = 'arsip';

    public const STATUS = [
        self::STATUS_DRAF => 'Draf',
        self::STATUS_BERLANGSUNG => 'Berlangsung',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_ARSIP => 'Arsip',
    ];

    protected $table = 'penilaian';

    protected $primaryKey = 'id_penilaian';

    protected $fillable = [
        'id_komponen_penilaian',
        'id_guru',
        'id_mata_pelajaran',
        'id_kelas',
        'id_semester',
        'id_tahun_ajaran',
        'nama',
        'deskripsi',
        'tanggal_penilaian',
        'batas_pengumpulan',
        'skor_maksimal',
        'status',
        'dipublikasikan',
        'dipublikasikan_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penilaian' => 'date',
            'batas_pengumpulan' => 'date',
            'skor_maksimal' => 'decimal:2',
            'dipublikasikan' => 'boolean',
            'dipublikasikan_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function scopeTerhitung(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_BERLANGSUNG, self::STATUS_SELESAI]);
    }

    public function scopeTerbuka(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_DRAF, self::STATUS_BERLANGSUNG]);
    }

    public function komponen(): BelongsTo
    {
        return $this->belongsTo(KomponenPenilaian::class, 'id_komponen_penilaian', 'id_komponen_penilaian');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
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

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'id_tahun_ajaran', 'id_tahun_ajaran');
    }

    public function nilaiSiswa(): HasMany
    {
        return $this->hasMany(NilaiSiswa::class, 'id_penilaian', 'id_penilaian');
    }
}
