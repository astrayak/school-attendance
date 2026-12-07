<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\RiwayatKelasSiswa;
use App\Models\Semester;
use App\Models\Siswa;
use App\Services\LayananNilai;
use App\Services\LayananPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapNilaiController extends Controller
{
    public function __construct(
        private readonly LayananNilai $nilai,
        private readonly LayananPeriode $periode,
    ) {}

    public function index(Request $request): View
    {
        return view('guru.nilai.rekap', $this->konteks($request));
    }

    public function cetak(Request $request): View
    {
        return view('guru.nilai.cetak', $this->konteks($request));
    }

    public function ekspor(Request $request): StreamedResponse|RedirectResponse
    {
        $konteks = $this->konteks($request);
        $mapel = $konteks['mapelTerpilih'];
        $kelas = $konteks['kelasTerpilih'];
        $semester = $konteks['semester'];

        $namaFile = 'nilai-'.str_replace(' ', '-', strtolower($mapel->nama_mata_pelajaran))
            .'-'.str_replace(' ', '-', strtolower($kelas->nama_kelas))
            .'-'.$semester->nama_semester.'-'.$semester->id_semester.'.csv';

        return response()->streamDownload(function () use ($konteks) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");

            $header = ['NIS', 'Nama Siswa'];

            foreach ($konteks['ringkasan']['komponen'] as $komponen) {
                $header[] = $komponen->jenis?->nama.' ('.$komponen->bobot.'%)';
            }

            $header[] = 'Nilai Akhir';
            $header[] = 'KKM';
            $header[] = 'Status';
            fputcsv($keluaran, $header);

            foreach ($konteks['ringkasan']['baris'] as $baris) {
                $data = [$baris['siswa']->nis, $baris['siswa']->nama_lengkap];

                foreach ($baris['komponen'] as $detail) {
                    $data[] = $detail['skor'] === null ? '' : $detail['skor'];
                }

                $data[] = $baris['nilai_akhir'] === null ? '' : $baris['nilai_akhir'];
                $data[] = $baris['kkm'];
                $data[] = $baris['tuntas'] === null ? 'Belum ada nilai' : ($baris['tuntas'] ? 'Tuntas' : 'Belum tuntas');
                fputcsv($keluaran, $data);
            }

            fclose($keluaran);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function siswa(Request $request, Siswa $siswa): View
    {
        $pengguna = $request->user();
        $semesterList = Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get();
        $idSemester = $request->integer('semester') ?: ($this->periode->idAktif() ?? $semesterList->first()?->id_semester);

        abort_unless($idSemester, 404, 'Belum ada semester.');

        $semester = $this->nilai->semester($idSemester);
        $kelas = $this->kelasSiswa($siswa, $semester);

        abort_unless($kelas, 404, 'Siswa tidak terdaftar pada semester tersebut.');

        $penugasan = $this->nilai->penugasanAktif($pengguna, $idSemester)
            ->where('id_kelas', $kelas->id_kelas);

        abort_if($penugasan->isEmpty(), 403, 'Anda tidak mengampu kelas ini pada semester tersebut.');

        $daftar = $this->nilai->ringkasanMapelSiswa($siswa, $kelas->id_kelas, $idSemester);

        return view('guru.nilai.siswa', [
            'siswa' => $siswa->load('pengguna'),
            'kelas' => $kelas,
            'semester' => $semester,
            'semesterList' => $semesterList,
            'daftar' => $daftar,
            'kkm' => $daftar->first()['ringkasan']['kkm'] ?? 75,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function konteks(Request $request): array
    {
        $pengguna = $request->user();

        $semesterList = Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get();
        $idSemester = $request->integer('semester') ?: ($this->periode->idAktif() ?? $semesterList->first()?->id_semester);

        abort_unless($idSemester, 404, 'Belum ada semester yang dapat direkap.');

        $penugasan = $this->nilai->penugasanAktif($pengguna, $idSemester);
        $idMapel = $request->integer('mapel') ?: $penugasan->first()?->id_mata_pelajaran;
        $idKelas = $request->integer('kelas') ?: $penugasan->firstWhere('id_mata_pelajaran', $idMapel)?->id_kelas;

        abort_if(! $idMapel || ! $idKelas, 404, 'Pilih mata pelajaran dan kelas yang Anda ampu.');
        abort_unless($this->nilai->bolehKelola($pengguna, (int) $idMapel, (int) $idKelas, (int) $idSemester), 403);

        $semester = $this->nilai->semester((int) $idSemester);
        $ringkasan = $this->nilai->ringkasanKelas((int) $idMapel, (int) $idKelas, (int) $idSemester);

        /** @var Collection<int, array<string, mixed>> $baris */
        $baris = $ringkasan['baris'];
        $nilaiAkhir = $baris->pluck('nilai_akhir')->filter(fn ($angka) => $angka !== null);

        $statistik = [
            'siswa' => $ringkasan['siswa']->count(),
            'rata_rata' => $nilaiAkhir->isEmpty() ? null : round((float) $nilaiAkhir->avg(), 2),
            'tertinggi' => $nilaiAkhir->isEmpty() ? null : (float) $nilaiAkhir->max(),
            'terendah' => $nilaiAkhir->isEmpty() ? null : (float) $nilaiAkhir->min(),
            'tuntas' => $baris->where('tuntas', true)->count(),
            'belum_tuntas' => $baris->where('tuntas', false)->count(),
            'belum_lengkap' => $baris->where('status', '!=', 'lengkap')->count(),
        ];

        $mapel = MataPelajaran::query()
            ->whereIn('id_mata_pelajaran', $penugasan->pluck('id_mata_pelajaran')->unique())
            ->orderBy('nama_mata_pelajaran')
            ->get();

        $kelas = Kelas::query()
            ->whereIn('id_kelas', $penugasan->where('id_mata_pelajaran', $idMapel)->pluck('id_kelas')->unique())
            ->orderBy('nama_kelas')
            ->get();

        return [
            'semester' => $semester,
            'semesterList' => $semesterList,
            'penugasan' => $penugasan,
            'mapel' => $mapel,
            'kelas' => $kelas,
            'mapelTerpilih' => $mapel->firstWhere('id_mata_pelajaran', (int) $idMapel)
                ?? MataPelajaran::query()->find($idMapel),
            'kelasTerpilih' => $kelas->firstWhere('id_kelas', (int) $idKelas)
                ?? Kelas::query()->find($idKelas),
            'ringkasan' => $ringkasan,
            'statistik' => $statistik,
            'idMapel' => (int) $idMapel,
            'idKelas' => (int) $idKelas,
        ];
    }

    protected function kelasSiswa(Siswa $siswa, Semester $semester): ?Kelas
    {
        $mulai = $semester->tanggal_mulai->toDateString();
        $selesai = $semester->tanggal_selesai?->toDateString() ?? $mulai;

        return RiwayatKelasSiswa::query()
            ->with('kelas')
            ->where('id_siswa', $siswa->id_siswa)
            ->whereDate('tanggal_mulai', '<=', $selesai)
            ->where(function ($q) use ($mulai) {
                $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', $mulai);
            })
            ->orderByDesc('tanggal_mulai')
            ->first()?->kelas;
    }
}
