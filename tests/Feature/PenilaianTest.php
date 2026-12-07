<?php

namespace Tests\Feature;

use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\NilaiSiswa;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\RemedialNilai;
use App\Models\RiwayatNilai;
use App\Models\Semester;
use App\Models\Siswa;
use App\Services\LayananNilai;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PenilaianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-20 11:35:00'));
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function pengguna(string $email): Pengguna
    {
        return Pengguna::where('email', $email)->firstOrFail();
    }

    private function semester(): Semester
    {
        return Semester::where('status_aktif', true)->firstOrFail();
    }

    private function kelas(string $nama = 'X IPA 1'): Kelas
    {
        return Kelas::where('nama_kelas', $nama)->firstOrFail();
    }

    private function mapel(string $kode): MataPelajaran
    {
        return MataPelajaran::where('kode_mata_pelajaran', $kode)->firstOrFail();
    }

    private function buatPenilaian(
        Pengguna $guru,
        string $kodeMapel,
        string $kodeJenis,
        string $nama,
        float $bobot,
        float $skorMaksimal = 100,
        string $status = Penilaian::STATUS_BERLANGSUNG,
        ?Kelas $kelas = null,
    ): Penilaian {
        $kelas ??= $this->kelas();
        $semester = $this->semester();
        $mapel = $this->mapel($kodeMapel);
        $jenis = JenisPenilaian::where('kode', $kodeJenis)->firstOrFail();

        $komponen = app(LayananNilai::class)->komponenJenis(
            $mapel->id_mata_pelajaran,
            $kelas->id_kelas,
            $semester->id_semester,
            $jenis->id_jenis_penilaian,
        );

        $komponen->update(['bobot' => $bobot]);

        return Penilaian::create([
            'id_komponen_penilaian' => $komponen->id_komponen_penilaian,
            'id_guru' => $guru->guru->id_guru,
            'id_mata_pelajaran' => $mapel->id_mata_pelajaran,
            'id_kelas' => $kelas->id_kelas,
            'id_semester' => $semester->id_semester,
            'id_tahun_ajaran' => $semester->id_tahun_ajaran,
            'nama' => $nama,
            'tanggal_penilaian' => '2026-11-18',
            'skor_maksimal' => $skorMaksimal,
            'status' => $status,
        ]);
    }

    public function test_guru_membuat_penilaian_dan_menyimpan_nilai_massal(): void
    {
        $guru = $this->pengguna('guru@sekolah.test');
        $semester = $this->semester();
        $kelas = $this->kelas();
        $mapel = $this->mapel('MAT');
        $jenis = JenisPenilaian::where('kode', 'tugas')->firstOrFail();

        $this->actingAs($guru)
            ->post(route('guru.nilai.store'), [
                'nama' => 'Tugas Persamaan Kuadrat',
                'id_mata_pelajaran' => $mapel->id_mata_pelajaran,
                'id_kelas' => $kelas->id_kelas,
                'id_semester' => $semester->id_semester,
                'id_jenis_penilaian' => $jenis->id_jenis_penilaian,
                'bobot' => 20,
                'tanggal_penilaian' => '2026-11-18',
                'skor_maksimal' => 100,
                'status' => Penilaian::STATUS_BERLANGSUNG,
            ])
            ->assertRedirect();

        $penilaian = Penilaian::where('nama', 'Tugas Persamaan Kuadrat')->firstOrFail();
        $this->assertSame($guru->guru->id_guru, $penilaian->id_guru);
        $this->assertSame(20.0, (float) $penilaian->komponen->bobot);

        $siswa = app(LayananNilai::class)->siswaKelas($kelas->id_kelas, $semester);
        $this->assertCount(12, $siswa);

        $andi = $siswa->firstWhere('nis', '2425001');
        $bunga = $siswa->firstWhere('nis', '2425002');
        $citra = $siswa->firstWhere('nis', '2425003');

        $this->actingAs($guru)
            ->post(route('guru.nilai.simpan', $penilaian), [
                'nilai' => [
                    $andi->id_siswa => ['nilai' => 90, 'status' => NilaiSiswa::STATUS_DINILAI, 'catatan' => 'Sangat baik'],
                    $bunga->id_siswa => ['nilai' => null, 'status' => NilaiSiswa::STATUS_TIDAK_MENGIKUTI, 'catatan' => null],
                    $citra->id_siswa => ['nilai' => null, 'status' => NilaiSiswa::STATUS_BELUM, 'catatan' => null],
                ],
                'alasan' => 'Pengisian tugas pertama',
            ])
            ->assertRedirect(route('guru.nilai.input', $penilaian));

        $nilaiAndi = NilaiSiswa::where('id_penilaian', $penilaian->id_penilaian)
            ->where('id_siswa', $andi->id_siswa)->firstOrFail();
        $nilaiBunga = NilaiSiswa::where('id_siswa', $bunga->id_siswa)->where('id_penilaian', $penilaian->id_penilaian)->firstOrFail();

        $this->assertSame('90.00', $nilaiAndi->nilai);
        $this->assertSame(NilaiSiswa::STATUS_DINILAI, $nilaiAndi->status_nilai);
        $this->assertNull($nilaiBunga->nilai);
        $this->assertSame(NilaiSiswa::STATUS_TIDAK_MENGIKUTI, $nilaiBunga->status_nilai);

        // Nilai kosong bukan nol: baris belum dinilai tetap tanpa nilai.
        $this->assertSame(
            0,
            NilaiSiswa::where('id_penilaian', $penilaian->id_penilaian)
                ->where('id_siswa', $citra->id_siswa)->whereNotNull('nilai')->count()
        );

        $this->assertSame(2, RiwayatNilai::count());

        $ringkasan = app(LayananNilai::class)->ringkasanKelas(
            $mapel->id_mata_pelajaran,
            $kelas->id_kelas,
            $semester->id_semester,
        );

        $barisAndi = $ringkasan['baris']->get($andi->id_siswa);
        $barisBunga = $ringkasan['baris']->get($bunga->id_siswa);
        $barisCitra = $ringkasan['baris']->get($citra->id_siswa);

        $this->assertSame(90.0, (float) $barisAndi['nilai_akhir']);
        $this->assertSame(0.0, (float) $barisBunga['nilai_akhir']);
        $this->assertNull($barisCitra['nilai_akhir']);
        $this->assertSame('belum_lengkap', $barisCitra['status']);
        $this->assertSame('lengkap', $barisAndi['status']);

        $this->assertDatabaseHas('log_aktivitas', [
            'id_pengguna' => $guru->id_pengguna,
            'jenis_aktivitas' => 'simpan_nilai',
        ]);
    }

    public function test_otorisasi_penilaian_ditegakkan_di_backend(): void
    {
        $budi = $this->pengguna('guru@sekolah.test');
        $siti = $this->pengguna('siti@sekolah.test');
        $admin = $this->pengguna('admin@sekolah.test');
        $siswa = $this->pengguna('siswa@sekolah.test');

        $penilaian = $this->buatPenilaian($budi, 'MAT', 'uts', 'UTS Matematika', 30);
        $siswaKelas = app(LayananNilai::class)->siswaKelas($penilaian->id_kelas, $this->semester())->first();

        // Guru lain tidak boleh membuka dan mengubah nilai penilaian ini.
        $this->actingAs($siti)->get(route('guru.nilai.input', $penilaian))->assertForbidden();
        $this->actingAs($siti)->post(route('guru.nilai.simpan', $penilaian), [
            'nilai' => [$siswaKelas->id_siswa => ['nilai' => 100, 'status' => NilaiSiswa::STATUS_DINILAI]],
        ])->assertForbidden();

        // Guru lain juga tidak boleh membuat penilaian pada mapel yang bukan penugasannya.
        $this->actingAs($siti)->post(route('guru.nilai.store'), [
            'nama' => 'Penilaian Ilegal',
            'id_mata_pelajaran' => $this->mapel('MAT')->id_mata_pelajaran,
            'id_kelas' => $this->kelas()->id_kelas,
            'id_semester' => $this->semester()->id_semester,
            'id_jenis_penilaian' => JenisPenilaian::where('kode', 'kuis')->value('id_jenis_penilaian'),
            'tanggal_penilaian' => '2026-11-18',
            'skor_maksimal' => 100,
            'status' => Penilaian::STATUS_DRAF,
        ])->assertForbidden();

        $this->assertDatabaseMissing('penilaian', ['nama' => 'Penilaian Ilegal']);

        // Siswa dan admin tidak masuk area guru.
        $this->actingAs($siswa)->get(route('guru.nilai.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('guru.nilai.index'))->assertForbidden();

        // Pembuat penilaian tetap dapat mengakses.
        $this->actingAs($budi)->get(route('guru.nilai.input', $penilaian))->assertOk();
    }

    public function test_perhitungan_bobot_skor_maksimal_kosong_dan_remedial(): void
    {
        $guru = $this->pengguna('guru@sekolah.test');
        $kelas = $this->kelas();
        $semester = $this->semester();
        $siswa = app(LayananNilai::class)->siswaKelas($kelas->id_kelas, $semester)->firstWhere('nis', '2425001');
        $layanan = app(LayananNilai::class);

        $tugas = $this->buatPenilaian($guru, 'MAT', 'tugas', 'Tugas 1', 20);
        $kuis = $this->buatPenilaian($guru, 'MAT', 'kuis', 'Kuis 1', 10, 50);
        $uts = $this->buatPenilaian($guru, 'MAT', 'uts', 'UTS', 30);
        $uas = $this->buatPenilaian($guru, 'MAT', 'uas', 'UAS', 40, 100, Penilaian::STATUS_DRAF);

        $layanan->simpanNilai($tugas, [$siswa->id_siswa => ['nilai' => 80, 'status' => NilaiSiswa::STATUS_DINILAI]], $guru);
        $layanan->simpanNilai($kuis, [$siswa->id_siswa => ['nilai' => 40, 'status' => NilaiSiswa::STATUS_DINILAI]], $guru);
        $layanan->simpanNilai($uts, [$siswa->id_siswa => ['nilai' => 90, 'status' => NilaiSiswa::STATUS_DINILAI]], $guru);

        $ringkasan = $layanan->ringkasanKelas($this->mapel('MAT')->id_mata_pelajaran, $kelas->id_kelas, $semester->id_semester);
        $baris = $ringkasan['baris']->get($siswa->id_siswa);

        $this->assertTrue($ringkasan['bobot_sesuai']);
        $this->assertSame(100.0, (float) $ringkasan['bobot_total']);
        $this->assertSame('sebagian', $baris['status']);
        // (80×20 + 80×10 + 90×30) / 60 = 85 — UAS yang masih draf tidak dihitung.
        $this->assertSame(85.0, (float) $baris['nilai_akhir']);
        $this->assertSame(80.0, (float) $baris['komponen'][1]['skor'], 'Kuis diskalakan dari skor maksimal 50.');

        $uas->update(['status' => Penilaian::STATUS_BERLANGSUNG]);
        $layanan->simpanNilai($uas, [$siswa->id_siswa => ['nilai' => 100, 'status' => NilaiSiswa::STATUS_DINILAI]], $guru);

        $baris = $layanan->ringkasanKelas($this->mapel('MAT')->id_mata_pelajaran, $kelas->id_kelas, $semester->id_semester)['baris']->get($siswa->id_siswa);

        $this->assertSame('lengkap', $baris['status']);
        $this->assertSame(91.0, (float) $baris['nilai_akhir']);

        // Remedial menaikkan nilai efektif tanpa menghapus nilai lama.
        $nilaiTugas = NilaiSiswa::where('id_penilaian', $tugas->id_penilaian)->where('id_siswa', $siswa->id_siswa)->firstOrFail();
        $layanan->simpanRemedial($nilaiTugas, 95, $guru, 'Perbaikan tugas');

        $nilaiTugas->refresh()->load('remedial');
        $this->assertSame('80.00', $nilaiTugas->nilai);
        $this->assertSame(1, RemedialNilai::where('id_nilai', $nilaiTugas->id_nilai)->count());
        $this->assertSame(95.0, (float) $layanan->nilaiEfektif($nilaiTugas, 'nilai_tertinggi'));

        $baris = $layanan->ringkasanKelas($this->mapel('MAT')->id_mata_pelajaran, $kelas->id_kelas, $semester->id_semester)['baris']->get($siswa->id_siswa);

        // (95×20 + 80×10 + 90×30 + 100×40) / 100 = 94.
        $this->assertSame(94.0, (float) $baris['nilai_akhir']);
    }

    public function test_penguncian_semester_menolak_perubahan_nilai(): void
    {
        $guru = $this->pengguna('guru@sekolah.test');
        $admin = $this->pengguna('admin@sekolah.test');
        $penilaian = $this->buatPenilaian($guru, 'MAT', 'tugas', 'Tugas Terkunci', 20);
        $siswa = app(LayananNilai::class)->siswaKelas($penilaian->id_kelas, $this->semester())->first();
        $layanan = app(LayananNilai::class);

        $this->actingAs($admin)
            ->post(route('admin.kunci-nilai.toggle', $this->semester()), ['catatan' => 'Nilai sudah final'])
            ->assertRedirect();

        $this->assertTrue($layanan->terkunci($this->semester()->id_semester));

        $this->actingAs($guru)
            ->post(route('guru.nilai.simpan', $penilaian), [
                'nilai' => [$siswa->id_siswa => ['nilai' => 90, 'status' => NilaiSiswa::STATUS_DINILAI]],
            ])
            ->assertSessionHasErrors('nilai');

        $this->assertDatabaseMissing('nilai_siswa', [
            'id_penilaian' => $penilaian->id_penilaian,
            'id_siswa' => $siswa->id_siswa,
            'nilai' => 90,
        ]);

        $this->expectException(ValidationException::class);
        $layanan->simpanNilai($penilaian, [$siswa->id_siswa => ['nilai' => 90, 'status' => NilaiSiswa::STATUS_DINILAI]], $guru);
    }

    public function test_siswa_hanya_melihat_nilai_terpublikasi_miliknya(): void
    {
        $guru = $this->pengguna('guru@sekolah.test');
        $siswa = $this->pengguna('siswa@sekolah.test');
        $layanan = app(LayananNilai::class);
        $murid = $siswa->siswa;

        $publik = $this->buatPenilaian($guru, 'MAT', 'tugas', 'Tugas Publik', 20);
        $draf = $this->buatPenilaian($guru, 'MAT', 'kuis', 'Tugas Draft', 10);

        $layanan->simpanNilai($publik, [$murid->id_siswa => ['nilai' => 88, 'status' => NilaiSiswa::STATUS_DINILAI]], $guru);
        $layanan->simpanNilai($draf, [$murid->id_siswa => ['nilai' => 70, 'status' => NilaiSiswa::STATUS_DINILAI]], $guru);

        $publik->update([
            'status' => Penilaian::STATUS_SELESAI,
            'dipublikasikan' => true,
            'dipublikasikan_pada' => now(),
        ]);

        $this->actingAs($siswa)
            ->get(route('siswa.nilai.index'))
            ->assertOk()
            ->assertSee('Tugas Publik')
            ->assertDontSee('Tugas Draft')
            ->assertDontSee('70');

        // Nilai akhir hanya dari penilaian yang dipublikasikan.
        $ringkasan = $layanan->ringkasanKelas(
            $publik->id_mata_pelajaran,
            $publik->id_kelas,
            $publik->id_semester,
            true,
        );

        $this->assertSame(88.0, (float) $ringkasan['baris']->get($murid->id_siswa)['nilai_akhir']);

        // Siswa tidak dapat membuka detail akademik siswa lain.
        $lain = Siswa::where('nis', '!=', $murid->nis)->first();
        $this->actingAs($siswa)->get(route('guru.nilai.siswa', $lain))->assertForbidden();
    }

    public function test_halaman_penilaian_admin_dan_guru_dapat_dirender(): void
    {
        $admin = $this->pengguna('admin@sekolah.test');
        $guru = $this->pengguna('guru@sekolah.test');
        $penilaian = $this->buatPenilaian($guru, 'MAT', 'tugas', 'Tugas Render', 20);

        $this->actingAs($admin);
        foreach ([
            'admin.jenis-penilaian.index',
            'admin.komponen-penilaian.index',
            'admin.kriteria-penilaian.index',
            'admin.kunci-nilai.index',
            'admin.laporan-nilai.index',
        ] as $rute) {
            $this->get(route($rute))->assertOk();
        }

        $this->get(route('admin.laporan-nilai.detail', [
            'semester' => $penilaian->id_semester,
            'mapel' => $penilaian->id_mata_pelajaran,
            'kelas' => $penilaian->id_kelas,
        ]))->assertOk();

        $this->actingAs($guru);
        $this->get(route('guru.nilai.index'))->assertOk();
        $this->get(route('guru.nilai.create'))->assertOk();
        $this->get(route('guru.nilai.edit', $penilaian))->assertOk();
        $this->get(route('guru.nilai.input', $penilaian))->assertOk();
        $this->get(route('guru.nilai.rekap'))->assertOk();
        $this->get(route('guru.nilai.rekap.cetak', [
            'semester' => $penilaian->id_semester,
            'mapel' => $penilaian->id_mata_pelajaran,
            'kelas' => $penilaian->id_kelas,
        ]))->assertOk();
        $this->get(route('guru.nilai.siswa', [
            'siswa' => Siswa::where('nis', '2425001')->value('id_siswa'),
            'semester' => $penilaian->id_semester,
        ]))->assertOk();
    }
}
