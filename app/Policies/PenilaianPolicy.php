<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Services\LayananNilai;

class PenilaianPolicy
{
    public function view(Pengguna $pengguna, Penilaian $penilaian): bool
    {
        return $this->boleh($pengguna, $penilaian);
    }

    public function kelola(Pengguna $pengguna, Penilaian $penilaian): bool
    {
        return $this->boleh($pengguna, $penilaian);
    }

    public function nilai(Pengguna $pengguna, Penilaian $penilaian): bool
    {
        return $this->boleh($pengguna, $penilaian);
    }

    protected function boleh(Pengguna $pengguna, Penilaian $penilaian): bool
    {
        return $pengguna->isAdmin() || app(LayananNilai::class)->bolehKelola(
            $pengguna,
            $penilaian->id_mata_pelajaran,
            $penilaian->id_kelas,
            $penilaian->id_semester,
        );
    }
}
