<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Guru\Concerns\ProfilGuru;
use App\Http\Requests\PenilaianRequest;
use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\NilaiSiswa;
use App\Models\Penilaian;
use App\Models\Semester;
use App\Services\LayananLogAktivitas;
use App\Services\LayananNilai;
use App\Services\LayananPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenilaianController extends Controller
{
    use ProfilGuru;

    public function __construct(
        private readonly LayananNilai $nilai,
        private readonly LayananPeriode $periode,
        private readonly LayananLogAktivitas $log,
    ) {}

    public function index(Request $request): View
    {
        $guru = $this->profilGuru($request);
        $pengguna = $request->user();

        $semesterList = Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get();
        $idSemester = $request->integer('semester') ?: ($this->periode->idAktif() ?? $semesterList->first()?->id_semester);
        $idKelas = $request->integer('kelas') ?: null;
        $status = (string) $request->query('status');
        $status = array_key_exists($status, Penilaian::STATUS) ? $status : null;

        $penugasan = $this->nilai->penugasanAktif($pengguna, $idSemester);

        $daftar = Penilaian::query()
            ->with(['kelas', 'mataPelajaran', 'komponen.jenis'])
            ->where('id_guru', $guru->id_guru)
            ->when($idSemester, fn ($q) => $q->where('id_semester', $idSemester))
            ->when($idKelas, fn ($q) => $q->where('id_kelas', $idKelas))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->withCount(['nilaiSiswa as terisi' => fn ($q) => $q->where('status_nilai', '!=', NilaiSiswa::STATUS_BELUM)])
            ->orderByDesc('tanggal_penilaian')
            ->orderByDesc('id_penilaian')
            ->paginate(15)
            ->withQueryString();

        $jumlahSiswa = [];
        foreach ($penugasan as $item) {
            $jumlahSiswa[$item->id_kelas] ??= $this->nilai->siswaKelas($item->id_kelas, $item->semester)->count();
        }

        $kelas = Kelas::query()
            ->whereIn('id_kelas', $penugasan->pluck('id_kelas')->unique())
            ->orderBy('nama_kelas')
            ->get();

        return view('guru.nilai.index', compact(
            'daftar',
            'penugasan',
            'kelas',
            'semesterList',
            'idSemester',
            'idKelas',
            'status',
            'jumlahSiswa',
        ));
    }

    public function create(Request $request): View
    {
        $pengguna = $request->user();
        $semesterList = Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get();
        $idSemester = $request->integer('semester') ?: ($this->periode->idAktif() ?? $semesterList->first()?->id_semester);
        $penugasan = $this->nilai->penugasanAktif($pengguna, $idSemester);

        return view('guru.nilai.create', [
            'penugasan' => $penugasan,
            'jenis' => JenisPenilaian::query()->where('status_aktif', true)->orderBy('urutan')->get(),
            'semesterList' => $semesterList,
            'idSemester' => $idSemester,
            'bobotKomponen' => $this->nilai->komponen(
                (int) $penugasan->first()?->id_mata_pelajaran,
                (int) $penugasan->first()?->id_kelas,
                (int) $idSemester,
            )->pluck('bobot', 'id_jenis_penilaian'),
        ]);
    }

    public function store(PenilaianRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $guru = $this->profilGuru($request);

        abort_unless(
            $this->nilai->bolehKelola($request->user(), (int) $data['id_mata_pelajaran'], (int) $data['id_kelas'], (int) $data['id_semester']),
            403,
            'Anda tidak mengampu mata pelajaran ini pada kelas dan semester tersebut.',
        );

        $semester = $this->nilai->semester((int) $data['id_semester']);
        $this->nilai->pastikanTerbuka($semester->id_semester);

        $komponen = $this->nilai->komponenJenis(
            (int) $data['id_mata_pelajaran'],
            (int) $data['id_kelas'],
            (int) $data['id_semester'],
            (int) $data['id_jenis_penilaian'],
        );

        if (isset($data['bobot']) && $data['bobot'] !== null) {
            $komponen->update(['bobot' => $data['bobot']]);
        }

        $penilaian = Penilaian::create([
            'id_komponen_penilaian' => $komponen->id_komponen_penilaian,
            'id_guru' => $guru->id_guru,
            'id_mata_pelajaran' => $data['id_mata_pelajaran'],
            'id_kelas' => $data['id_kelas'],
            'id_semester' => $data['id_semester'],
            'id_tahun_ajaran' => $semester->id_tahun_ajaran,
            'nama' => $data['nama'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'tanggal_penilaian' => $data['tanggal_penilaian'],
            'batas_pengumpulan' => $data['batas_pengumpulan'] ?? null,
            'skor_maksimal' => $data['skor_maksimal'],
            'status' => $data['status'],
        ]);

        $this->log->catat(
            $request->user(),
            'buat_penilaian',
            'Penilaian',
            "Membuat penilaian {$penilaian->nama}.",
            'penilaian',
            $penilaian->id_penilaian,
        );

        return redirect()
            ->route('guru.nilai.input', $penilaian)
            ->with('sukses', 'Penilaian berhasil dibuat. Masukkan nilai siswa pada tabel di bawah.');
    }

    public function edit(Request $request, Penilaian $penilaian): View
    {
        $this->authorize('kelola', $penilaian);

        $pengguna = $request->user();
        $semesterList = Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get();

        return view('guru.nilai.edit', [
            'penilaian' => $penilaian->load(['kelas', 'mataPelajaran', 'semester', 'komponen.jenis']),
            'penugasan' => $this->nilai->penugasanAktif($pengguna, $penilaian->id_semester),
            'jenis' => JenisPenilaian::query()->where('status_aktif', true)->orderBy('urutan')->get(),
            'semesterList' => $semesterList,
            'idSemester' => $penilaian->id_semester,
            'bobotKomponen' => collect([$penilaian->komponen?->id_jenis_penilaian => $penilaian->komponen?->bobot])->filter(),
        ]);
    }

    public function update(PenilaianRequest $request, Penilaian $penilaian): RedirectResponse
    {
        $this->authorize('kelola', $penilaian);

        $data = $request->validated();
        $this->nilai->pastikanTerbuka($penilaian->id_semester);

        $komponen = $this->nilai->komponenJenis(
            (int) $data['id_mata_pelajaran'],
            (int) $data['id_kelas'],
            (int) $data['id_semester'],
            (int) $data['id_jenis_penilaian'],
        );

        if (isset($data['bobot']) && $data['bobot'] !== null) {
            $komponen->update(['bobot' => $data['bobot']]);
        }

        $semester = $this->nilai->semester((int) $data['id_semester']);
        $sebelum = $penilaian->toArray();

        $penilaian->update([
            'id_komponen_penilaian' => $komponen->id_komponen_penilaian,
            'id_mata_pelajaran' => $data['id_mata_pelajaran'],
            'id_kelas' => $data['id_kelas'],
            'id_semester' => $data['id_semester'],
            'id_tahun_ajaran' => $semester->id_tahun_ajaran,
            'nama' => $data['nama'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'tanggal_penilaian' => $data['tanggal_penilaian'],
            'batas_pengumpulan' => $data['batas_pengumpulan'] ?? null,
            'skor_maksimal' => $data['skor_maksimal'],
            'status' => $data['status'],
        ]);

        $this->log->catat(
            $request->user(),
            'ubah_penilaian',
            'Penilaian',
            "Memperbarui penilaian {$penilaian->nama}.",
            'penilaian',
            $penilaian->id_penilaian,
            $sebelum,
            $penilaian->fresh()->toArray(),
        );

        return redirect()
            ->route('guru.nilai.index')
            ->with('sukses', 'Penilaian berhasil diperbarui.');
    }

    public function ubahStatus(Request $request, Penilaian $penilaian): RedirectResponse
    {
        $this->authorize('kelola', $penilaian);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Penilaian::STATUS))],
        ], [], ['status' => 'status penilaian']);

        $this->nilai->pastikanTerbuka($penilaian->id_semester);

        $sebelum = $penilaian->status;
        $penilaian->update(['status' => $data['status']]);

        $this->log->catat(
            $request->user(),
            'status_penilaian',
            'Penilaian',
            "Mengubah status penilaian {$penilaian->nama} menjadi {$data['status']}.",
            'penilaian',
            $penilaian->id_penilaian,
            ['status' => $sebelum],
            ['status' => $data['status']],
        );

        return back()->with('sukses', 'Status penilaian berhasil diperbarui.');
    }

    public function publikasi(Request $request, Penilaian $penilaian): RedirectResponse
    {
        $this->authorize('kelola', $penilaian);
        $this->nilai->pastikanTerbuka($penilaian->id_semester);

        if (! $penilaian->dipublikasikan && $penilaian->status !== Penilaian::STATUS_SELESAI) {
            return back()->with('error', 'Tandai penilaian sebagai selesai sebelum dipublikasikan ke siswa.');
        }

        $baru = ! $penilaian->dipublikasikan;

        $penilaian->update([
            'dipublikasikan' => $baru,
            'dipublikasikan_pada' => $baru ? now() : null,
        ]);

        $this->log->catat(
            $request->user(),
            $baru ? 'publikasi_nilai' : 'tarik_publikasi_nilai',
            'Penilaian',
            ($baru ? 'Mempublikasikan' : 'Menarik publikasi')." nilai {$penilaian->nama}.",
            'penilaian',
            $penilaian->id_penilaian,
        );

        return back()->with('sukses', $baru
            ? 'Nilai berhasil dipublikasikan ke siswa.'
            : 'Publikasi nilai ditarik kembali.');
    }
}
