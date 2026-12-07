<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KomponenPenilaian;
use App\Models\MataPelajaran;
use App\Models\NilaiSiswa;
use App\Models\Penilaian;
use App\Models\RiwayatNilai;
use App\Models\Semester;
use App\Services\LayananNilai;
use App\Services\LayananPeriode;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanNilaiController extends Controller
{
    public function __construct(
        private readonly LayananNilai $nilai,
        private readonly LayananPeriode $periode,
    ) {}

    public function index(Request $request): View
    {
        $semesterList = Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get();
        $idSemester = $request->integer('semester') ?: ($this->periode->idAktif() ?? $semesterList->first()?->id_semester);
        $idMapel = $request->integer('mapel') ?: null;
        $idKelas = $request->integer('kelas') ?: null;

        $baris = collect();

        if ($idSemester) {
            $cakupan = Penilaian::query()
                ->where('id_semester', $idSemester)
                ->when($idMapel, fn ($q) => $q->where('id_mata_pelajaran', $idMapel))
                ->when($idKelas, fn ($q) => $q->where('id_kelas', $idKelas))
                ->select('id_mata_pelajaran', 'id_kelas')
                ->distinct()
                ->get();

            $cakupanKomponen = KomponenPenilaian::query()
                ->where('id_semester', $idSemester)
                ->where('status_aktif', true)
                ->when($idMapel, fn ($q) => $q->where('id_mata_pelajaran', $idMapel))
                ->when($idKelas, fn ($q) => $q->where('id_kelas', $idKelas))
                ->select('id_mata_pelajaran', 'id_kelas')
                ->distinct()
                ->get();

            $pasangan = $cakupan->concat($cakupanKomponen)
                ->unique(fn ($item) => $item->id_mata_pelajaran.'-'.$item->id_kelas)
                ->values();

            $mapel = MataPelajaran::query()->get()->keyBy('id_mata_pelajaran');
            $kelas = Kelas::query()->get()->keyBy('id_kelas');

            $baris = $pasangan->map(function ($item) use ($idSemester, $mapel, $kelas) {
                $ringkasan = $this->nilai->ringkasanKelas(
                    (int) $item->id_mata_pelajaran,
                    (int) $item->id_kelas,
                    (int) $idSemester,
                );

                $nilaiAkhir = $ringkasan['baris']->pluck('nilai_akhir')->filter(fn ($angka) => $angka !== null);

                return [
                    'mata_pelajaran' => $mapel->get($item->id_mata_pelajaran),
                    'kelas' => $kelas->get($item->id_kelas),
                    'jumlah_penilaian' => $ringkasan['penilaian']->count(),
                    'jumlah_siswa' => $ringkasan['siswa']->count(),
                    'bobot_total' => $ringkasan['bobot_total'],
                    'bobot_sesuai' => $ringkasan['bobot_sesuai'],
                    'rata_rata' => $nilaiAkhir->isEmpty() ? null : round((float) $nilaiAkhir->avg(), 2),
                    'tuntas' => $ringkasan['baris']->where('tuntas', true)->count(),
                    'belum_tuntas' => $ringkasan['baris']->where('tuntas', false)->count(),
                    'belum_lengkap' => $ringkasan['baris']->where('status', '!=', 'lengkap')->count(),
                ];
            })->filter(fn (array $item) => $item['mata_pelajaran'] && $item['kelas'])->values();
        }

        return view('admin.penilaian.laporan', [
            'semesterList' => $semesterList,
            'mapelList' => MataPelajaran::query()->orderBy('nama_mata_pelajaran')->get(),
            'kelasList' => Kelas::query()->orderBy('nama_kelas')->get(),
            'idSemester' => (int) $idSemester,
            'idMapel' => $idMapel,
            'idKelas' => $idKelas,
            'baris' => $baris,
        ]);
    }

    public function detail(Request $request): View
    {
        $data = $request->validate([
            'semester' => ['required', 'integer', 'exists:semester,id_semester'],
            'mapel' => ['required', 'integer', 'exists:mata_pelajaran,id_mata_pelajaran'],
            'kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
        ]);

        $semester = $this->nilai->semester((int) $data['semester']);
        $ringkasan = $this->nilai->ringkasanKelas(
            (int) $data['mapel'],
            (int) $data['kelas'],
            (int) $data['semester'],
        );

        $idPenilaian = Penilaian::query()
            ->where('id_mata_pelajaran', $data['mapel'])
            ->where('id_kelas', $data['kelas'])
            ->where('id_semester', $data['semester'])
            ->pluck('id_penilaian');

        $riwayat = RiwayatNilai::query()
            ->with(['nilai.siswa', 'pengguna'])
            ->whereIn('id_nilai', NilaiSiswa::query()->whereIn('id_penilaian', $idPenilaian)->pluck('id_nilai'))
            ->orderByDesc('waktu_perubahan')
            ->limit(30)
            ->get();

        return view('admin.penilaian.laporan-detail', [
            'semester' => $semester,
            'ringkasan' => $ringkasan,
            'mapel' => MataPelajaran::query()->find($data['mapel']),
            'kelas' => Kelas::query()->find($data['kelas']),
            'terkunci' => $this->nilai->terkunci((int) $data['semester']),
            'riwayat' => $riwayat,
        ]);
    }
}
