<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanNilaiRequest;
use App\Models\NilaiSiswa;
use App\Models\Penilaian;
use App\Models\RiwayatNilai;
use App\Services\LayananNilai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NilaiController extends Controller
{
    public function __construct(private readonly LayananNilai $nilai) {}

    public function input(Request $request, Penilaian $penilaian): View
    {
        $this->authorize('view', $penilaian);

        $penilaian->load([
            'kelas',
            'mataPelajaran',
            'semester.tahunAjaran',
            'komponen.jenis',
            'guru',
        ]);

        $siswa = $this->nilai->siswaKelas($penilaian->id_kelas, $penilaian->semester);

        $catatan = NilaiSiswa::query()
            ->with('remedial')
            ->where('id_penilaian', $penilaian->id_penilaian)
            ->get()
            ->keyBy('id_siswa');

        $riwayat = RiwayatNilai::query()
            ->with(['pengguna', 'nilai.siswa'])
            ->whereIn('id_nilai', $catatan->pluck('id_nilai'))
            ->orderByDesc('waktu_perubahan')
            ->limit(12)
            ->get();

        $terkunci = $this->nilai->terkunci($penilaian->id_semester);
        $bisaUbah = ! $terkunci && in_array($penilaian->status, [Penilaian::STATUS_DRAF, Penilaian::STATUS_BERLANGSUNG], true);

        $ringkasanStatus = [
            'dinilai' => $catatan->where('status_nilai', NilaiSiswa::STATUS_DINILAI)->count(),
            'remedial' => $catatan->where('status_nilai', NilaiSiswa::STATUS_REMEDIAL)->count(),
            'tidak_mengikuti' => $catatan->where('status_nilai', NilaiSiswa::STATUS_TIDAK_MENGIKUTI)->count(),
        ];

        $kebijakanRemedial = $this->nilai->kebijakan()['remedial'];
        $efektif = $catatan->map(fn (NilaiSiswa $item) => $this->nilai->nilaiEfektif($item, $kebijakanRemedial))->all();

        return view('guru.nilai.input', compact(
            'penilaian',
            'siswa',
            'catatan',
            'riwayat',
            'terkunci',
            'bisaUbah',
            'ringkasanStatus',
            'efektif',
        ));
    }

    public function simpan(SimpanNilaiRequest $request, Penilaian $penilaian): RedirectResponse
    {
        $this->authorize('nilai', $penilaian);

        $data = $request->validated();
        $hasil = $this->nilai->simpanNilai($penilaian, $data['nilai'], $request->user(), $data['alasan'] ?? null);

        return redirect()
            ->route('guru.nilai.input', $penilaian)
            ->with('sukses', "Nilai tersimpan: {$hasil['diproses']} siswa diperiksa, {$hasil['berubah']} perubahan tercatat.");
    }

    public function remedial(Request $request, Penilaian $penilaian, NilaiSiswa $nilai): RedirectResponse
    {
        $this->authorize('nilai', $penilaian);

        abort_unless(
            (int) $nilai->id_penilaian === (int) $penilaian->id_penilaian,
            404,
            'Data nilai tidak termasuk penilaian ini.',
        );

        $data = $request->validate([
            'nilai_remedial' => ['required', 'numeric', 'min:0'],
            'tanggal_remedial' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [], [
            'nilai_remedial' => 'nilai remedial',
            'tanggal_remedial' => 'tanggal remedial',
            'catatan' => 'catatan remedial',
        ]);

        $this->nilai->simpanRemedial(
            $nilai,
            (float) $data['nilai_remedial'],
            $request->user(),
            $data['catatan'] ?? null,
            $data['tanggal_remedial'] ?? null,
        );

        return redirect()
            ->route('guru.nilai.input', $penilaian)
            ->with('sukses', 'Nilai remedial berhasil dicatat. Nilai lama tetap tersimpan pada riwayat.');
    }
}
