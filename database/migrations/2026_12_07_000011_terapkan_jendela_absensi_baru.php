<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Nilai lama => nilai baru. Perubahan hanya diterapkan bila nilai efektif
     * masih sama dengan nilai lama, sehingga pengaturan yang sudah disesuaikan
     * admin tidak tertimpa.
     *
     * @var array<string, array{lama: string, baru: string, deskripsi: string}>
     */
    private array $perubahan = [
        'menit_buka_sebelum_selesai' => [
            'lama' => '15',
            'baru' => '30',
            'deskripsi' => 'Absensi dibuka sebelum pelajaran berakhir (menit)',
        ],
        'menit_tutup_setelah_selesai' => [
            'lama' => '0',
            'baru' => '120',
            'deskripsi' => 'Absensi ditutup setelah pelajaran berakhir (menit)',
        ],
    ];

    public function up(): void
    {
        $this->terapkan(true);
    }

    public function down(): void
    {
        $this->terapkan(false);
    }

    private function terapkan(bool $keNilaiBaru): void
    {
        $hariIni = now()->toDateString();

        foreach ($this->perubahan as $kunci => $perubahan) {
            $efektif = DB::table('pengaturan_sistem')
                ->where('kunci', $kunci)
                ->where('status_aktif', true)
                ->whereDate('tanggal_berlaku', '<=', $hariIni)
                ->orderByDesc('tanggal_berlaku')
                ->orderByDesc('id_pengaturan')
                ->first();

            $dari = $keNilaiBaru ? $perubahan['lama'] : $perubahan['baru'];
            $ke = $keNilaiBaru ? $perubahan['baru'] : $perubahan['lama'];

            if (! $efektif || (string) $efektif->nilai !== $dari) {
                continue;
            }

            $barisHariIni = DB::table('pengaturan_sistem')
                ->where('kunci', $kunci)
                ->whereDate('tanggal_berlaku', $hariIni)
                ->first();

            if ($barisHariIni) {
                DB::table('pengaturan_sistem')
                    ->where('id_pengaturan', $barisHariIni->id_pengaturan)
                    ->update(['nilai' => $ke, 'diperbarui_pada' => now()]);

                continue;
            }

            DB::table('pengaturan_sistem')->insert([
                'kunci' => $kunci,
                'nilai' => $ke,
                'tipe' => 'angka',
                'deskripsi' => $perubahan['deskripsi'],
                'tanggal_berlaku' => $hariIni,
                'status_aktif' => true,
                'dibuat_oleh' => null,
                'dibuat_pada' => now(),
                'diperbarui_pada' => now(),
            ]);
        }
    }
};
