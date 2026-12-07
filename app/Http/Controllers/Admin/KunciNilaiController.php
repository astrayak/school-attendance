<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KunciNilai;
use App\Models\Semester;
use App\Services\LayananLogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KunciNilaiController extends Controller
{
    public function __construct(private readonly LayananLogAktivitas $log) {}

    public function index(): View
    {
        $daftar = Semester::query()
            ->with('tahunAjaran')
            ->withCount(['penugasanGuru as jumlah_penugasan'])
            ->orderByDesc('tanggal_mulai')
            ->get();

        $kunci = KunciNilai::query()
            ->with('penggunaTerakhir')
            ->get()
            ->keyBy('id_semester');

        return view('admin.penilaian.kunci', compact('daftar', 'kunci'));
    }

    public function toggle(Request $request, Semester $semester): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [], ['catatan' => 'catatan']);

        $kunci = KunciNilai::query()->firstOrNew(['id_semester' => $semester->id_semester]);

        if (! $kunci->terkunci && blank($data['catatan'] ?? null)) {
            return back()->with('error', 'Isi catatan alasan penguncian nilai.');
        }

        $baru = ! $kunci->terkunci;

        $kunci->fill([
            'terkunci' => $baru,
            'id_pengguna_terakhir' => $request->user()->id_pengguna,
            'terkunci_pada' => $baru ? now() : null,
            'catatan' => $data['catatan'] ?? $kunci->catatan,
        ])->save();

        $this->log->catat(
            $request->user(),
            $baru ? 'kunci_nilai' : 'buka_kunci_nilai',
            'Penilaian',
            ($baru ? 'Mengunci' : 'Membuka kunci').' nilai semester '.$semester->nama_semester.' '.$semester->tahunAjaran?->nama_tahun_ajaran.'.',
            'kunci_nilai',
            $kunci->id_kunci_nilai,
            ['terkunci' => ! $baru],
            ['terkunci' => $baru, 'catatan' => $data['catatan'] ?? null],
        );

        return back()->with('sukses', $baru
            ? 'Nilai semester dikunci. Guru tidak dapat mengubah nilai sampai kunci dibuka.'
            : 'Kunci nilai semester dibuka.');
    }
}
