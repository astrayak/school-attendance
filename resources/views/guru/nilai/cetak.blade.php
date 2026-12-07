@extends('layouts.app')

@section('judul', 'Cetak Rekap Nilai')
@section('deskripsi', $mapelTerpilih?->nama_mata_pelajaran.' · '.$kelasTerpilih?->nama_kelas)

@section('aksi')
    <button type="button" onclick="window.print()" class="ds-btn ds-btn--primary ds-btn--sm">
        <i data-lucide="printer" class="h-4 w-4"></i> Cetak Sekarang
    </button>
    <a href="{{ route('guru.nilai.rekap', ['semester' => $semester->id_semester, 'mapel' => $idMapel, 'kelas' => $idKelas]) }}" class="ds-btn ds-btn--subtle ds-btn--sm">Kembali</a>
@endsection

@section('konten')
<style>
    @media print {
        body { background: #fff !important; }
        aside, nav, header, footer, .no-print { display: none !important; }
        .ds-card { border: 1px solid #ccc !important; box-shadow: none !important; }
        main { padding: 0 !important; }
    }
</style>

<div class="ds-card">
    <div>
        <div class="mb-6 border-b border-line pb-4 text-center">
            <p class="font-serif text-lg font-semibold text-ink">{{ config('app.name') }}</p>
            <p class="mt-1 text-sm text-ink-soft">Rekap Nilai Akademik</p>
            <p class="mt-0.5 text-xs text-ink-muted">
                {{ $mapelTerpilih?->nama_mata_pelajaran }} · {{ $kelasTerpilih?->nama_kelas }} ·
                {{ ucfirst($semester->nama_semester) }} {{ $semester->tahunAjaran?->nama_tahun_ajaran }}
            </p>
        </div>

        <div class="mb-4 grid gap-2 text-xs text-ink-soft sm:grid-cols-3">
            <p>Jumlah siswa: <strong class="text-ink">{{ $statistik['siswa'] }}</strong></p>
            <p>Rata-rata: <strong class="text-ink">{{ $statistik['rata_rata'] ?? '—' }}</strong></p>
            <p>KKM: <strong class="text-ink">{{ rtrim(rtrim(number_format((float) $ringkasan['kkm'], 2, ',', '.'), '0'), ',') }}</strong></p>
            <p>Tuntas: <strong class="text-ink">{{ $statistik['tuntas'] }}</strong></p>
            <p>Belum tuntas: <strong class="text-ink">{{ $statistik['belum_tuntas'] }}</strong></p>
            <p>Belum lengkap: <strong class="text-ink">{{ $statistik['belum_lengkap'] }}</strong></p>
        </div>

        <table class="min-w-full border border-line text-[12px]">
            <thead class="bg-paper">
                <tr>
                    <th class="border border-line px-2 py-2 text-left">No</th>
                    <th class="border border-line px-2 py-2 text-left">NIS</th>
                    <th class="border border-line px-2 py-2 text-left">Nama Siswa</th>
                    @foreach ($ringkasan['komponen'] as $komponen)
                        <th class="border border-line px-2 py-2 text-center">{{ $komponen->jenis?->nama }} ({{ $komponen->bobot }}%)</th>
                    @endforeach
                    <th class="border border-line px-2 py-2 text-center">Nilai Akhir</th>
                    <th class="border border-line px-2 py-2 text-center">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ringkasan['baris'] as $baris)
                    <tr>
                        <td class="border border-line px-2 py-1.5">{{ $loop->iteration }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $baris['siswa']->nis }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $baris['siswa']->nama_lengkap }}</td>
                        @foreach ($baris['komponen'] as $detail)
                            <td class="border border-line px-2 py-1.5 text-center">{{ $detail['skor'] ?? '—' }}</td>
                        @endforeach
                        <td class="border border-line px-2 py-1.5 text-center font-semibold">{{ $baris['nilai_akhir'] ?? '—' }}</td>
                        <td class="border border-line px-2 py-1.5 text-center">
                            {{ $baris['tuntas'] === null ? 'Belum ada nilai' : ($baris['tuntas'] ? 'Tuntas' : 'Belum tuntas') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-6 flex justify-between text-xs text-ink-muted">
            <p>Dicetak: {{ now()->translatedFormat('d F Y H:i') }}</p>
            <p>Guru: {{ auth()->user()->nama_pengguna }}</p>
        </div>
    </div>
</div>
@endsection
