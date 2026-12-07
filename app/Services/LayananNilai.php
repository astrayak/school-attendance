<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KomponenPenilaian;
use App\Models\KriteriaKetuntasan;
use App\Models\KunciNilai;
use App\Models\NilaiSiswa;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\PenugasanGuru;
use App\Models\RemedialNilai;
use App\Models\RiwayatNilai;
use App\Models\Semester;
use App\Models\Siswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayananNilai
{
    public const KEBIJAKAN_NILAI_KOSONG = [
        'normalisasi' => 'Normalisasi bobot yang sudah ada',
        'tunggu_lengkap' => 'Tunggu sampai semua komponen terisi',
    ];

    public const KEBIJAKAN_REMEDIAL = [
        'nilai_tertinggi' => 'Ambil nilai tertinggi',
        'nilai_remedial' => 'Pakai nilai remedial terakhir',
        'nilai_asli' => 'Pertahankan nilai asli',
    ];

    public function __construct(
        private readonly LayananPengaturan $pengaturan,
        private readonly LayananPeriode $periode,
        private readonly LayananLogAktivitas $log,
    ) {}

    public function semester(int $idSemester): Semester
    {
        return Semester::query()->with('tahunAjaran')->findOrFail($idSemester);
    }

    /**
     * Penugasan mengajar aktif milik pengguna, beserta mapel/kelas/semester.
     *
     * @return Collection<int, PenugasanGuru>
     */
    public function penugasanAktif(Pengguna $pengguna, ?int $idSemester = null): Collection
    {
        $guru = $pengguna->guru;

        if (! $guru) {
            return collect();
        }

        return PenugasanGuru::query()
            ->with(['mataPelajaran', 'kelas', 'semester.tahunAjaran'])
            ->where('id_guru', $guru->id_guru)
            ->where('status_aktif', true)
            ->when($idSemester, fn ($q) => $q->where('id_semester', $idSemester))
            ->orderByDesc('id_semester')
            ->orderBy('id_kelas')
            ->get();
    }

    public function bolehKelola(Pengguna $pengguna, int $idMapel, int $idKelas, int $idSemester): bool
    {
        if ($pengguna->isAdmin()) {
            return true;
        }

        $guru = $pengguna->guru;
        $semester = Semester::query()->find($idSemester);

        if (! $guru || ! $semester) {
            return false;
        }

        return PenugasanGuru::query()
            ->where('id_guru', $guru->id_guru)
            ->where('id_mata_pelajaran', $idMapel)
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->where('status_aktif', true)
            ->whereDate('tanggal_mulai', '<=', $semester->tanggal_selesai?->toDateString() ?? $semester->tanggal_mulai->toDateString())
            ->where(function ($q) use ($semester) {
                $q->whereNull('tanggal_selesai')
                    ->orWhereDate('tanggal_selesai', '>=', $semester->tanggal_mulai->toDateString());
            })
            ->exists();
    }

    public function terkunci(int $idSemester): bool
    {
        return KunciNilai::query()
            ->where('id_semester', $idSemester)
            ->where('terkunci', true)
            ->exists();
    }

    /**
     * Pastikan nilai pada semester ini masih boleh diubah.
     */
    public function pastikanTerbuka(int $idSemester): void
    {
        if ($this->terkunci($idSemester)) {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai pada semester ini sudah dikunci. Minta administrator membuka kunci terlebih dahulu.',
            ]);
        }
    }

    /**
     * Rombongan siswa yang berada di kelas pada rentang semester.
     *
     * @return Collection<int, Siswa>
     */
    public function siswaKelas(int $idKelas, Semester $semester): Collection
    {
        $mulai = $semester->tanggal_mulai->toDateString();
        $selesai = $semester->tanggal_selesai?->toDateString() ?? $semester->tanggal_mulai->toDateString();

        return Siswa::query()
            ->with('pengguna')
            ->where('status_siswa', 'aktif')
            ->whereHas('riwayatKelas', function ($q) use ($idKelas, $mulai, $selesai) {
                $q->where('id_kelas', $idKelas)
                    ->whereDate('tanggal_mulai', '<=', $selesai)
                    ->where(function ($qq) use ($mulai) {
                        $qq->whereNull('tanggal_selesai')
                            ->orWhereDate('tanggal_selesai', '>=', $mulai);
                    });
            })
            ->orderBy('nama_lengkap')
            ->get();
    }

    /**
     * Komponen bobot aktif pada satu cakupan mapel/kelas/semester.
     *
     * @return Collection<int, KomponenPenilaian>
     */
    public function komponen(int $idMapel, int $idKelas, int $idSemester): Collection
    {
        return KomponenPenilaian::query()
            ->with('jenis')
            ->where('id_mata_pelajaran', $idMapel)
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->where('status_aktif', true)
            ->get()
            ->sortBy(fn (KomponenPenilaian $item) => [$item->jenis?->urutan ?? 999, $item->id_komponen_penilaian])
            ->values();
    }

    public function komponenJenisTersimpan(int $idMapel, int $idKelas, int $idSemester, int $idJenis): ?KomponenPenilaian
    {
        return KomponenPenilaian::query()
            ->where('id_mata_pelajaran', $idMapel)
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->where('id_jenis_penilaian', $idJenis)
            ->first();
    }

    public function komponenJenis(int $idMapel, int $idKelas, int $idSemester, int $idJenis): KomponenPenilaian
    {
        return $this->komponenJenisTersimpan($idMapel, $idKelas, $idSemester, $idJenis)
            ?? KomponenPenilaian::query()->create([
                'id_mata_pelajaran' => $idMapel,
                'id_kelas' => $idKelas,
                'id_semester' => $idSemester,
                'id_jenis_penilaian' => $idJenis,
                'bobot' => 0,
                'status_aktif' => true,
            ]);
    }

    public function kkm(int $idMapel, int $idKelas, int $idSemester): float
    {
        $kriteria = KriteriaKetuntasan::query()
            ->where('id_semester', $idSemester)
            ->where('status_aktif', true)
            ->where(function ($q) use ($idMapel, $idKelas) {
                $q->whereNull('id_mata_pelajaran')->orWhere('id_mata_pelajaran', $idMapel);
            })
            ->where(function ($q) use ($idKelas) {
                $q->whereNull('id_kelas')->orWhere('id_kelas', $idKelas);
            })
            ->get();

        $terpilih = $kriteria
            ->sortByDesc(fn (KriteriaKetuntasan $item) => ($item->id_mata_pelajaran ? 2 : 0) + ($item->id_kelas ? 1 : 0))
            ->first();

        return $terpilih
            ? (float) $terpilih->nilai_kkm
            : (float) $this->pengaturan->nilai('kkm_bawaan', 75);
    }

    public function kebijakan(): array
    {
        return [
            'nilai_kosong' => (string) $this->pengaturan->nilai('kebijakan_nilai_kosong', 'normalisasi'),
            'remedial' => (string) $this->pengaturan->nilai('kebijakan_nilai_remedial', 'nilai_tertinggi'),
            'desimal' => (int) $this->pengaturan->nilai('pembulatan_nilai', 2),
        ];
    }

    /**
     * Ringkasan nilai seluruh siswa pada satu mapel/kelas/semester.
     *
     * @return array<string, mixed>
     */
    public function ringkasanKelas(int $idMapel, int $idKelas, int $idSemester, bool $hanyaDipublikasikan = false): array
    {
        $semester = $this->semester($idSemester);
        $komponen = $this->komponen($idMapel, $idKelas, $idSemester);
        $penilaian = Penilaian::query()
            ->with('komponen.jenis')
            ->where('id_mata_pelajaran', $idMapel)
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->when($hanyaDipublikasikan, fn ($q) => $q->where('dipublikasikan', true))
            ->terhitung()
            ->orderBy('tanggal_penilaian')
            ->orderBy('id_penilaian')
            ->get();

        $siswa = $this->siswaKelas($idKelas, $semester);

        $nilai = NilaiSiswa::query()
            ->with('remedial')
            ->whereIn('id_penilaian', $penilaian->pluck('id_penilaian'))
            ->whereIn('id_siswa', $siswa->pluck('id_siswa'))
            ->get()
            ->groupBy('id_siswa');

        $kebijakan = $this->kebijakan();
        $kkm = $this->kkm($idMapel, $idKelas, $idSemester);
        $bobotTotal = round((float) $komponen->sum(fn ($k) => (float) $k->bobot), 2);

        $baris = $siswa->mapWithKeys(function (Siswa $murid) use ($komponen, $penilaian, $nilai, $kebijakan, $kkm, $bobotTotal) {
            $nilaiSiswa = $nilai->get($murid->id_siswa, collect())->keyBy('id_penilaian');

            return [$murid->id_siswa => $this->hitungBaris(
                $murid,
                $komponen,
                $penilaian,
                $nilaiSiswa,
                $kebijakan,
                $kkm,
                $bobotTotal,
            )];
        });

        return [
            'semester' => $semester,
            'komponen' => $komponen,
            'penilaian' => $penilaian,
            'siswa' => $siswa,
            'baris' => $baris,
            'kkm' => $kkm,
            'bobot_total' => $bobotTotal,
            'bobot_sesuai' => abs($bobotTotal - 100) < 0.01,
            'kebijakan' => $kebijakan,
        ];
    }

    /**
     * @param  Collection<int, KomponenPenilaian>  $komponen
     * @param  Collection<int, Penilaian>  $penilaian
     * @param  Collection<int, NilaiSiswa>  $nilaiSiswa
     * @return array<string, mixed>
     */
    protected function hitungBaris(
        Siswa $murid,
        Collection $komponen,
        Collection $penilaian,
        Collection $nilaiSiswa,
        array $kebijakan,
        float $kkm,
        float $bobotTotal,
    ): array {
        $detailKomponen = [];
        $jumlah = 0.0;
        $bobotTerisi = 0.0;

        foreach ($komponen as $itemKomponen) {
            $daftar = $penilaian->where('id_komponen_penilaian', $itemKomponen->id_komponen_penilaian);
            $rincian = [];
            $totalNormal = 0.0;
            $hitung = 0;

            foreach ($daftar as $itemPenilaian) {
                $catatanNilai = $nilaiSiswa->get($itemPenilaian->id_penilaian);
                $efektif = $this->nilaiEfektif($catatanNilai, $kebijakan['remedial']);
                $normal = $efektif === null
                    ? null
                    : round(($efektif / max((float) $itemPenilaian->skor_maksimal, 0.01)) * 100, $kebijakan['desimal'] + 1);

                if ($normal !== null) {
                    $totalNormal += $normal;
                    $hitung++;
                }

                $rincian[] = [
                    'penilaian' => $itemPenilaian,
                    'nilai' => $catatanNilai,
                    'nilai_efektif' => $efektif,
                    'normalisasi' => $normal,
                    'status' => $catatanNilai?->status_nilai ?? NilaiSiswa::STATUS_BELUM,
                ];
            }

            $skorKomponen = $hitung > 0 ? round($totalNormal / $hitung, $kebijakan['desimal']) : null;
            $bobot = (float) $itemKomponen->bobot;

            if ($skorKomponen !== null) {
                $jumlah += $skorKomponen * $bobot;
                $bobotTerisi += $bobot;
            }

            $detailKomponen[] = [
                'komponen' => $itemKomponen,
                'bobot' => $bobot,
                'skor' => $skorKomponen,
                'rincian' => $rincian,
            ];
        }

        $status = match (true) {
            $penilaian->isEmpty() || $bobotTotal <= 0 => 'belum_ada',
            $bobotTerisi <= 0 => 'belum_lengkap',
            $bobotTerisi + 0.001 < $bobotTotal => 'sebagian',
            default => 'lengkap',
        };

        if ($kebijakan['nilai_kosong'] === 'tunggu_lengkap') {
            $nilaiAkhir = $status === 'lengkap' && $bobotTotal > 0
                ? round($jumlah / $bobotTotal, $kebijakan['desimal'])
                : null;
        } else {
            $nilaiAkhir = $bobotTerisi > 0
                ? round($jumlah / $bobotTerisi, $kebijakan['desimal'])
                : null;
        }

        return [
            'siswa' => $murid,
            'komponen' => $detailKomponen,
            'bobot_terisi' => round($bobotTerisi, 2),
            'nilai_akhir' => $nilaiAkhir,
            'status' => $status,
            'kkm' => $kkm,
            'tuntas' => $nilaiAkhir === null ? null : $nilaiAkhir >= $kkm,
        ];
    }

    public function nilaiEfektif(?NilaiSiswa $nilai, string $kebijakanRemedial): ?float
    {
        if (! $nilai) {
            return null;
        }

        if ($nilai->status_nilai === NilaiSiswa::STATUS_BELUM) {
            return null;
        }

        if ($nilai->status_nilai === NilaiSiswa::STATUS_TIDAK_MENGIKUTI) {
            return 0.0;
        }

        $asli = $nilai->nilai !== null ? (float) $nilai->nilai : null;
        $remedial = $nilai->remedial->map(fn (RemedialNilai $item) => (float) $item->nilai_remedial);

        if ($remedial->isEmpty()) {
            return $asli;
        }

        if ($kebijakanRemedial === 'nilai_remedial') {
            return (float) $remedial->last();
        }

        if ($kebijakanRemedial === 'nilai_asli') {
            return $asli;
        }

        return round((float) collect([$asli, ...$remedial->all()])->max(), 2);
    }

    /**
     * Ringkasan nilai seorang siswa untuk seluruh mapel pada kelas/semester.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ringkasanMapelSiswa(Siswa $siswa, int $idKelas, int $idSemester): Collection
    {
        $idMapel = Penilaian::query()
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->distinct()
            ->pluck('id_mata_pelajaran');

        $idKomponen = KomponenPenilaian::query()
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->where('status_aktif', true)
            ->distinct()
            ->pluck('id_mata_pelajaran');

        return $idMapel->merge($idKomponen)
            ->unique()
            ->values()
            ->map(function (int $mapelId) use ($siswa, $idKelas, $idSemester) {
                $ringkasan = $this->ringkasanKelas($mapelId, $idKelas, $idSemester);
                $baris = $ringkasan['baris']->get($siswa->id_siswa);

                return [
                    'mata_pelajaran' => \App\Models\MataPelajaran::query()->find($mapelId),
                    'ringkasan' => $baris,
                    'komponen' => $ringkasan['komponen'],
                    'bobot_total' => $ringkasan['bobot_total'],
                    'bobot_sesuai' => $ringkasan['bobot_sesuai'],
                ];
            })
            ->filter(fn (array $item) => $item['mata_pelajaran'] !== null)
            ->sortBy(fn (array $item) => $item['mata_pelajaran']->nama_mata_pelajaran)
            ->values();
    }

    /**
     * Simpan nilai massal untuk satu penilaian. Nilai kosong tidak menjadi nol.
     *
     * @param  array<int|string, array<string, mixed>>  $baris
     * @return array{diproses: int, berubah: int}
     */
    public function simpanNilai(Penilaian $penilaian, array $baris, Pengguna $pengguna, ?string $alasan = null): array
    {
        $penilaian->loadMissing(['semester']);
        $this->pastikanBisaDiubah($penilaian);

        $siswa = $this->siswaKelas($penilaian->id_kelas, $penilaian->semester);
        $idSiswaSah = $siswa->pluck('id_siswa')->all();
        $skorMaks = (float) $penilaian->skor_maksimal;
        $diproses = 0;
        $berubah = 0;

        DB::transaction(function () use ($penilaian, $baris, $pengguna, $alasan, $idSiswaSah, $skorMaks, &$diproses, &$berubah) {
            foreach ($baris as $kunciSiswa => $isi) {
                $idSiswa = (int) $kunciSiswa;

                if (! in_array($idSiswa, $idSiswaSah, true)) {
                    continue;
                }

                $status = (string) ($isi['status'] ?? NilaiSiswa::STATUS_BELUM);

                if (! array_key_exists($status, NilaiSiswa::STATUS)) {
                    throw ValidationException::withMessages([
                        'nilai' => 'Status nilai tidak dikenali.',
                    ]);
                }

                $nilai = $isi['nilai'] ?? null;
                $nilai = ($nilai === null || $nilai === '') ? null : (float) $nilai;

                if ($nilai !== null && ($nilai < 0 || $nilai > $skorMaks)) {
                    throw ValidationException::withMessages([
                        'nilai' => "Nilai harus berada di antara 0 dan {$skorMaks}.",
                    ]);
                }

                if (in_array($status, [NilaiSiswa::STATUS_DINILAI, NilaiSiswa::STATUS_REMEDIAL], true) && $nilai === null) {
                    throw ValidationException::withMessages([
                        'nilai' => 'Nilai wajib diisi untuk siswa yang sudah dinilai.',
                    ]);
                }

                if (in_array($status, [NilaiSiswa::STATUS_BELUM, NilaiSiswa::STATUS_TIDAK_MENGIKUTI], true)) {
                    $nilai = null;
                }

                $catatan = $isi['catatan'] ?? null;
                $catatan = $catatan === null || $catatan === '' ? null : mb_substr((string) $catatan, 0, 255);

                $catatanNilai = NilaiSiswa::query()
                    ->where('id_penilaian', $penilaian->id_penilaian)
                    ->where('id_siswa', $idSiswa)
                    ->lockForUpdate()
                    ->first();

                $nilaiLama = $catatanNilai?->nilai !== null ? (float) $catatanNilai->nilai : null;
                $statusLama = $catatanNilai?->status_nilai ?? NilaiSiswa::STATUS_BELUM;
                $catatanLama = $catatanNilai?->catatan;

                $catatanNilai ??= new NilaiSiswa([
                    'id_penilaian' => $penilaian->id_penilaian,
                    'id_siswa' => $idSiswa,
                ]);

                $catatanNilai->fill([
                    'nilai' => $nilai,
                    'status_nilai' => $status,
                    'catatan' => $catatan,
                    'id_pengguna_penilai' => in_array($status, [NilaiSiswa::STATUS_BELUM], true)
                        ? $catatanNilai->id_pengguna_penilai
                        : $pengguna->id_pengguna,
                    'dinilai_pada' => $status === NilaiSiswa::STATUS_BELUM
                        ? null
                        : now(),
                ])->save();

                $diproses++;

                if ($nilaiLama !== $nilai || $statusLama !== $status || $catatanLama !== $catatan) {
                    RiwayatNilai::create([
                        'id_nilai' => $catatanNilai->id_nilai,
                        'nilai_sebelumnya' => $nilaiLama,
                        'nilai_sesudahnya' => $nilai,
                        'status_sebelumnya' => $statusLama,
                        'status_sesudahnya' => $status,
                        'alasan_perubahan' => $alasan ?? 'Penyimpanan nilai',
                        'id_pengguna' => $pengguna->id_pengguna,
                        'waktu_perubahan' => now(),
                    ]);

                    $berubah++;
                }
            }
        });

        $this->log->catat(
            $pengguna,
            'simpan_nilai',
            'Penilaian',
            "Menyimpan nilai {$penilaian->nama} ({$diproses} siswa, {$berubah} perubahan).",
            'penilaian',
            $penilaian->id_penilaian,
            null,
            ['diproses' => $diproses, 'berubah' => $berubah],
        );

        return ['diproses' => $diproses, 'berubah' => $berubah];
    }

    public function simpanRemedial(
        NilaiSiswa $nilai,
        float $nilaiRemedial,
        Pengguna $pengguna,
        ?string $catatan = null,
        ?string $tanggal = null,
    ): RemedialNilai {
        $nilai->loadMissing('penilaian');
        $penilaian = $nilai->penilaian;

        if (! $penilaian) {
            throw ValidationException::withMessages(['remedial' => 'Data penilaian tidak ditemukan.']);
        }

        $this->pastikanBisaDiubah($penilaian);

        $skorMaks = (float) $penilaian->skor_maksimal;

        if ($nilaiRemedial < 0 || $nilaiRemedial > $skorMaks) {
            throw ValidationException::withMessages([
                'nilai_remedial' => "Nilai remedial harus berada di antara 0 dan {$skorMaks}.",
            ]);
        }

        return DB::transaction(function () use ($nilai, $nilaiRemedial, $pengguna, $catatan, $tanggal) {
            $nilai = NilaiSiswa::query()->lockForUpdate()->findOrFail($nilai->id_nilai);
            $sebelum = $nilai->nilai !== null ? (float) $nilai->nilai : null;
            $statusSebelum = $nilai->status_nilai;

            $remedial = RemedialNilai::create([
                'id_nilai' => $nilai->id_nilai,
                'nilai_remedial' => $nilaiRemedial,
                'tanggal_remedial' => $tanggal ?: now()->toDateString(),
                'catatan' => $catatan ? mb_substr($catatan, 0, 255) : null,
                'id_pengguna_pembuat' => $pengguna->id_pengguna,
            ]);

            $nilai->update([
                'status_nilai' => NilaiSiswa::STATUS_REMEDIAL,
                'id_pengguna_penilai' => $pengguna->id_pengguna,
                'dinilai_pada' => now(),
            ]);

            RiwayatNilai::create([
                'id_nilai' => $nilai->id_nilai,
                'nilai_sebelumnya' => $sebelum,
                'nilai_sesudahnya' => $nilaiRemedial,
                'status_sebelumnya' => $statusSebelum,
                'status_sesudahnya' => NilaiSiswa::STATUS_REMEDIAL,
                'alasan_perubahan' => 'Remedial: '.($catatan ?: 'tanpa catatan'),
                'id_pengguna' => $pengguna->id_pengguna,
                'waktu_perubahan' => now(),
            ]);

            $this->log->catat(
                $pengguna,
                'remedial_nilai',
                'Penilaian',
                "Menambahkan remedial nilai #{$nilai->id_nilai} sebesar {$nilaiRemedial}.",
                'nilai_siswa',
                $nilai->id_nilai,
                ['nilai' => $sebelum, 'status' => $statusSebelum],
                ['nilai_remedial' => $nilaiRemedial],
            );

            return $remedial;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function statistikGuru(Pengguna $pengguna): array
    {
        $guru = $pengguna->guru;
        $idSemester = $this->periode->idAktif();

        if (! $guru) {
            return [
                'kelas' => 0,
                'mapel' => 0,
                'siswa' => 0,
                'aktif' => 0,
                'belum_selesai' => 0,
                'belum_lengkap' => 0,
            ];
        }

        $penugasan = $this->penugasanAktif($pengguna, $idSemester);
        $idKelas = $penugasan->pluck('id_kelas')->unique()->values();

        $jumlahSiswa = 0;
        $idSiswa = [];

        foreach ($idKelas as $kelasId) {
            $semester = $penugasan->firstWhere('id_kelas', $kelasId)?->semester;

            if (! $semester) {
                continue;
            }

            foreach ($this->siswaKelas($kelasId, $semester) as $murid) {
                $idSiswa[$murid->id_siswa] = true;
            }
        }

        $jumlahSiswa = count($idSiswa);

        $daftar = Penilaian::query()
            ->where('id_guru', $guru->id_guru)
            ->when($idSemester, fn ($q) => $q->where('id_semester', $idSemester))
            ->withCount(['nilaiSiswa as terisi' => fn ($q) => $q->where('status_nilai', '!=', NilaiSiswa::STATUS_BELUM)])
            ->get();

        $jumlahSiswaKelas = [];
        foreach ($penugasan as $item) {
            $jumlahSiswaKelas[$item->id_kelas] ??= $this->siswaKelas($item->id_kelas, $item->semester)->count();
        }

        $terbuka = $daftar->whereIn('status', [Penilaian::STATUS_DRAF, Penilaian::STATUS_BERLANGSUNG]);

        return [
            'kelas' => $idKelas->count(),
            'mapel' => $penugasan->pluck('id_mata_pelajaran')->unique()->count(),
            'siswa' => $jumlahSiswa,
            'aktif' => $daftar->where('status', Penilaian::STATUS_BERLANGSUNG)->count(),
            'belum_selesai' => $terbuka->count(),
            'belum_lengkap' => $terbuka
                ->filter(fn (Penilaian $item) => $item->terisi < ($jumlahSiswaKelas[$item->id_kelas] ?? 0))
                ->count(),
        ];
    }

    protected function pastikanBisaDiubah(Penilaian $penilaian): void
    {
        if (! in_array($penilaian->status, [Penilaian::STATUS_DRAF, Penilaian::STATUS_BERLANGSUNG], true)) {
            throw ValidationException::withMessages([
                'nilai' => 'Penilaian ini sudah selesai atau diarsipkan sehingga nilainya tidak dapat diubah.',
            ]);
        }

        $this->pastikanTerbuka($penilaian->id_semester);
    }
}
