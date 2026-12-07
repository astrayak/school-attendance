<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Semester;
use App\Services\LayananLogAktivitas;
use App\Services\LayananNilai;
use App\Services\LayananPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KomponenPenilaianController extends Controller
{
    public function __construct(
        private readonly LayananNilai $nilai,
        private readonly LayananPeriode $periode,
        private readonly LayananLogAktivitas $log,
    ) {}

    public function index(Request $request): View
    {
        $semesterList = Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get();
        $kelasList = Kelas::query()->orderBy('nama_kelas')->get();
        $mapelList = MataPelajaran::query()->orderBy('nama_mata_pelajaran')->get();

        $idSemester = $request->integer('semester') ?: ($this->periode->idAktif() ?? $semesterList->first()?->id_semester);
        $idKelas = $request->integer('kelas') ?: ($kelasList->firstWhere('status_kelas', 'aktif')?->id_kelas ?? $kelasList->first()?->id_kelas);
        $idMapel = $request->integer('mapel') ?: $mapelList->first()?->id_mata_pelajaran;

        $komponen = ($idSemester && $idKelas && $idMapel)
            ? $this->nilai->komponen((int) $idMapel, (int) $idKelas, (int) $idSemester)->loadCount('penilaian')
            : collect();

        return view('admin.penilaian.komponen', [
            'semesterList' => $semesterList,
            'kelasList' => $kelasList,
            'mapelList' => $mapelList,
            'jenis' => JenisPenilaian::query()->where('status_aktif', true)->orderBy('urutan')->get(),
            'komponen' => $komponen,
            'bobot' => $komponen->pluck('bobot', 'id_jenis_penilaian'),
            'total' => round((float) $komponen->sum(fn ($item) => (float) $item->bobot), 2),
            'idSemester' => (int) $idSemester,
            'idKelas' => (int) $idKelas,
            'idMapel' => (int) $idMapel,
            'terkunci' => $idSemester ? $this->nilai->terkunci((int) $idSemester) : false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_semester' => ['required', 'integer', 'exists:semester,id_semester'],
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'id_mata_pelajaran' => ['required', 'integer', 'exists:mata_pelajaran,id_mata_pelajaran'],
            'bobot' => ['required', 'array'],
            'bobot.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], [
            'id_semester' => 'semester',
            'id_kelas' => 'kelas',
            'id_mata_pelajaran' => 'mata pelajaran',
            'bobot' => 'bobot komponen',
        ]);

        $this->nilai->pastikanTerbuka((int) $data['id_semester']);

        $total = round(array_sum(array_map(
            fn ($nilaiBobot) => round((float) ($nilaiBobot ?? 0), 2),
            $data['bobot'],
        )), 2);

        if ($total > 100.01) {
            return back()->with('error', 'Total bobot melebihi 100%. Periksa kembali konfigurasi komponen.');
        }

        $diubah = 0;

        $idMapel = (int) $data['id_mata_pelajaran'];
        $idKelas = (int) $data['id_kelas'];
        $idSemester = (int) $data['id_semester'];

        foreach ($data['bobot'] as $idJenis => $nilaiBobot) {
            $bobot = round((float) ($nilaiBobot ?? 0), 2);
            $komponen = $this->nilai->komponenJenisTersimpan($idMapel, $idKelas, $idSemester, (int) $idJenis);

            // Komponen tanpa bobot cukup diperbarui bila sudah ada; jangan buat baris baru.
            if (! $komponen && $bobot <= 0) {
                continue;
            }

            $komponen ??= $this->nilai->komponenJenis($idMapel, $idKelas, $idSemester, (int) $idJenis);

            if ((float) $komponen->bobot !== $bobot) {
                $komponen->update(['bobot' => $bobot]);
                $diubah++;
            }
        }

        $this->log->catat(
            $request->user(),
            'ubah_komponen_nilai',
            'Penilaian',
            'Memperbarui bobot komponen penilaian (total '.round($total, 2).'%).',
            'komponen_penilaian',
            null,
            null,
            ['total' => round($total, 2), 'diubah' => $diubah],
        );

        return redirect()
            ->route('admin.komponen-penilaian.index', [
                'semester' => $data['id_semester'],
                'kelas' => $data['id_kelas'],
                'mapel' => $data['id_mata_pelajaran'],
            ])
            ->with('sukses', 'Bobot komponen disimpan (total '.round($total, 2).'%).');
    }
}
