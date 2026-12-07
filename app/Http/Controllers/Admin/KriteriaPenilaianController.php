<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KriteriaKetuntasan;
use App\Models\MataPelajaran;
use App\Models\Semester;
use App\Services\LayananLogAktivitas;
use App\Services\LayananNilai;
use App\Services\LayananPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KriteriaPenilaianController extends Controller
{
    public function __construct(
        private readonly LayananNilai $nilai,
        private readonly LayananPeriode $periode,
        private readonly LayananLogAktivitas $log,
    ) {}

    public function index(Request $request): View
    {
        $idEdit = $request->integer('edit') ?: null;

        return view('admin.penilaian.kriteria', [
            'daftar' => KriteriaKetuntasan::query()
                ->with(['semester.tahunAjaran', 'mataPelajaran', 'kelas'])
                ->orderByDesc('id_kriteria')
                ->paginate(20)
                ->withQueryString(),
            'edit' => $idEdit ? KriteriaKetuntasan::query()->find($idEdit) : null,
            'semesterList' => Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get(),
            'mapelList' => MataPelajaran::query()->orderBy('nama_mata_pelajaran')->get(),
            'kelasList' => Kelas::query()->orderBy('nama_kelas')->get(),
            'kkmBawaan' => (float) app(\App\Services\LayananPengaturan::class)->nilai('kkm_bawaan', 75),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_semester' => ['required', 'integer', 'exists:semester,id_semester'],
            'id_mata_pelajaran' => ['nullable', 'integer', 'exists:mata_pelajaran,id_mata_pelajaran'],
            'id_kelas' => ['nullable', 'integer', 'exists:kelas,id_kelas'],
            'nilai_kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ], [], [
            'id_semester' => 'semester',
            'id_mata_pelajaran' => 'mata pelajaran',
            'id_kelas' => 'kelas',
            'nilai_kkm' => 'nilai KKM',
            'deskripsi' => 'deskripsi',
        ]);

        $kriteria = KriteriaKetuntasan::query()->firstOrNew([
            'id_semester' => $data['id_semester'],
            'id_mata_pelajaran' => $data['id_mata_pelajaran'] ?? null,
            'id_kelas' => $data['id_kelas'] ?? null,
        ]);

        $kriteria->fill([
            'nilai_kkm' => $data['nilai_kkm'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'status_aktif' => true,
        ])->save();

        $this->log->catat(
            $request->user(),
            'simpan_kriteria_nilai',
            'Penilaian',
            'Menyimpan kriteria ketuntasan '.$kriteria->nilai_kkm.'.',
            'kriteria_ketuntasan',
            $kriteria->id_kriteria,
        );

        return redirect()->route('admin.kriteria-penilaian.index')
            ->with('sukses', 'Kriteria ketuntasan berhasil disimpan.');
    }

    public function status(Request $request, KriteriaKetuntasan $kriteria): RedirectResponse
    {
        $kriteria->update(['status_aktif' => ! $kriteria->status_aktif]);

        $this->log->catat(
            $request->user(),
            'status_kriteria_nilai',
            'Penilaian',
            ($kriteria->status_aktif ? 'Mengaktifkan' : 'Menonaktifkan').' kriteria ketuntasan.',
            'kriteria_ketuntasan',
            $kriteria->id_kriteria,
        );

        return back()->with('sukses', 'Status kriteria diperbarui.');
    }
}
