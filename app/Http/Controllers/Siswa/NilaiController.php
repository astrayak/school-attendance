<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Siswa\Concerns\ProfilSiswa;
use App\Models\MataPelajaran;
use App\Models\Penilaian;
use App\Services\LayananNilai;
use App\Services\LayananPeriode;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class NilaiController extends Controller
{
    use ProfilSiswa;

    public function __construct(
        private readonly LayananNilai $nilai,
        private readonly LayananPeriode $periode,
    ) {}

    public function index(Request $request): View
    {
        $siswa = $this->profilSiswa($request);
        $kelas = $siswa->kelasSaatIni();
        $semester = $this->periode->aktif();

        $daftar = collect();
        $belumAda = collect();

        if ($kelas && $semester) {
            $idMapel = Penilaian::query()
                ->where('id_kelas', $kelas->id_kelas)
                ->where('id_semester', $semester->id_semester)
                ->where('dipublikasikan', true)
                ->distinct()
                ->pluck('id_mata_pelajaran');

            $mapel = MataPelajaran::query()
                ->whereIn('id_mata_pelajaran', $idMapel)
                ->orderBy('nama_mata_pelajaran')
                ->get();

            foreach ($mapel as $item) {
                $ringkasan = $this->nilai->ringkasanKelas(
                    $item->id_mata_pelajaran,
                    $kelas->id_kelas,
                    $semester->id_semester,
                    true,
                );

                $baris = $ringkasan['baris']->get($siswa->id_siswa);

                $daftar->push([
                    'mata_pelajaran' => $item,
                    'ringkasan' => $baris,
                    'komponen' => $this->komponenTerpublikasi($baris),
                    'penilaian' => $ringkasan['penilaian'],
                    'kkm' => $ringkasan['kkm'],
                ]);
            }

            $belumAda = MataPelajaran::query()
                ->whereIn('id_mata_pelajaran', Penilaian::query()
                    ->where('id_kelas', $kelas->id_kelas)
                    ->where('id_semester', $semester->id_semester)
                    ->distinct()
                    ->pluck('id_mata_pelajaran'))
                ->whereNotIn('id_mata_pelajaran', $mapel->pluck('id_mata_pelajaran'))
                ->orderBy('nama_mata_pelajaran')
                ->get();
        }

        return view('siswa.nilai.index', compact('siswa', 'kelas', 'semester', 'daftar', 'belumAda'));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function komponenTerpublikasi(?array $baris): Collection
    {
        if (! $baris) {
            return collect();
        }

        return collect($baris['komponen'])->map(fn (array $item) => [
            'komponen' => $item['komponen'],
            'bobot' => $item['bobot'],
            'skor' => $item['skor'],
            'rincian' => collect($item['rincian'])
                ->filter(fn (array $rincian) => $rincian['penilaian']->dipublikasikan)
                ->values()
                ->all(),
        ]);
    }
}
