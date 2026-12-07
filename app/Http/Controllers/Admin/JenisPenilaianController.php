<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisPenilaian;
use App\Services\LayananLogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JenisPenilaianController extends Controller
{
    public function __construct(private readonly LayananLogAktivitas $log) {}

    public function index(Request $request): View
    {
        $idEdit = $request->integer('edit') ?: null;

        return view('admin.penilaian.jenis', [
            'daftar' => JenisPenilaian::query()
                ->withCount('komponen')
                ->orderBy('urutan')
                ->orderBy('nama')
                ->get(),
            'edit' => $idEdit ? JenisPenilaian::query()->find($idEdit) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $jenis = JenisPenilaian::create($data);

        $this->log->catat(
            $request->user(),
            'tambah_jenis_penilaian',
            'Penilaian',
            "Menambahkan jenis penilaian {$jenis->nama}.",
            'jenis_penilaian',
            $jenis->id_jenis_penilaian,
        );

        return redirect()->route('admin.jenis-penilaian.index')
            ->with('sukses', 'Jenis penilaian berhasil ditambahkan.');
    }

    public function update(Request $request, JenisPenilaian $jenisPenilaian): RedirectResponse
    {
        $data = $this->validasi($request, $jenisPenilaian);

        $sebelum = $jenisPenilaian->toArray();
        $jenisPenilaian->update($data);

        $this->log->catat(
            $request->user(),
            'ubah_jenis_penilaian',
            'Penilaian',
            "Memperbarui jenis penilaian {$jenisPenilaian->nama}.",
            'jenis_penilaian',
            $jenisPenilaian->id_jenis_penilaian,
            $sebelum,
            $jenisPenilaian->fresh()->toArray(),
        );

        return redirect()->route('admin.jenis-penilaian.index')
            ->with('sukses', 'Jenis penilaian berhasil diperbarui.');
    }

    public function status(Request $request, JenisPenilaian $jenisPenilaian): RedirectResponse
    {
        $jenisPenilaian->update(['status_aktif' => ! $jenisPenilaian->status_aktif]);

        $this->log->catat(
            $request->user(),
            'status_jenis_penilaian',
            'Penilaian',
            ($jenisPenilaian->status_aktif ? 'Mengaktifkan' : 'Menonaktifkan')." jenis penilaian {$jenisPenilaian->nama}.",
            'jenis_penilaian',
            $jenisPenilaian->id_jenis_penilaian,
        );

        return back()->with('sukses', 'Status jenis penilaian diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, ?JenisPenilaian $jenis = null): array
    {
        return $request->validate([
            'kode' => [
                'required', 'string', 'max:30', 'alpha_dash',
                Rule::unique('jenis_penilaian', 'kode')->ignore($jenis?->id_jenis_penilaian, 'id_jenis_penilaian'),
            ],
            'nama' => ['required', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
            'status_aktif' => ['required', 'boolean'],
        ], [], [
            'kode' => 'kode jenis',
            'nama' => 'nama jenis',
            'urutan' => 'urutan tampil',
        ]);
    }
}
