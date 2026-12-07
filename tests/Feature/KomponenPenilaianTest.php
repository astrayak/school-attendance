<?php

namespace Tests\Feature;

use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\KomponenPenilaian;
use App\Models\MataPelajaran;
use App\Models\Pengguna;
use App\Models\Semester;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KomponenPenilaianTest extends TestCase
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

    /**
     * @return array<string, string|float>
     */
    private function konteks(): array
    {
        return [
            'id_semester' => Semester::where('status_aktif', true)->value('id_semester'),
            'id_kelas' => Kelas::where('nama_kelas', 'X IPA 1')->value('id_kelas'),
            'id_mata_pelajaran' => MataPelajaran::where('kode_mata_pelajaran', 'MAT')->value('id_mata_pelajaran'),
        ];
    }

    /**
     * @param  array<int, string|float>  $bobot  id_jenis_penilaian => bobot
     */
    private function simpan(array $bobot)
    {
        return $this->actingAs(Pengguna::where('email', 'admin@sekolah.test')->firstOrFail())
            ->post(route('admin.komponen-penilaian.store'), $this->konteks() + ['bobot' => $bobot]);
    }

    /**
     * @return array<int, string>
     */
    private function semuaJenis(): array
    {
        return JenisPenilaian::where('status_aktif', true)
            ->orderBy('urutan')
            ->pluck('id_jenis_penilaian')
            ->all();
    }

    public function test_bobot_nol_tidak_membuat_komponen_apa_pun(): void
    {
        $this->assertSame(0, KomponenPenilaian::count());

        $bobot = array_fill_keys($this->semuaJenis(), '0');

        $this->simpan($bobot)->assertRedirect()->assertSessionHas('sukses');

        $this->assertSame(0, KomponenPenilaian::count());
    }

    public function test_bobot_positif_hanya_membuat_komponen_jenis_tersebut(): void
    {
        $jenis = $this->semuaJenis();
        $bobot = array_fill_keys($jenis, '0');
        $bobot[$jenis[0]] = '100';

        $this->simpan($bobot)->assertRedirect()->assertSessionHasNoErrors();

        $komponen = KomponenPenilaian::all();
        $this->assertCount(1, $komponen);
        $this->assertSame($jenis[0], $komponen->first()->id_jenis_penilaian);
        $this->assertSame('100.00', $komponen->first()->bobot);
        $this->assertTrue($komponen->first()->status_aktif);
    }

    public function test_total_bobot_lebih_dari_seratus_tidak_mengubah_apa_pun(): void
    {
        $jenis = $this->semuaJenis();

        $awal = array_fill_keys($jenis, '0');
        $awal[$jenis[0]] = '60';
        $this->simpan($awal)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, KomponenPenilaian::count());

        $terlalu = array_fill_keys($jenis, '0');
        $terlalu[$jenis[0]] = '60';
        $terlalu[$jenis[1]] = '50';

        $this->simpan($terlalu)->assertRedirect()->assertSessionHas('error');

        $komponen = KomponenPenilaian::all();
        $this->assertCount(1, $komponen);
        $this->assertSame('60.00', $komponen->first()->bobot);
        $this->assertSame(
            0,
            KomponenPenilaian::where('id_jenis_penilaian', $jenis[1])->count(),
            'Jenis kedua tidak boleh dibuat ketika total ditolak.'
        );
    }
}
