@extends('layouts.app')

@section('judul', $mapel?->nama_mata_pelajaran.' — '.$kelas?->nama_kelas)
@section('deskripsi', ucfirst($semester->nama_semester).' '.$semester->tahunAjaran?->nama_tahun_ajaran.' · KKM '.$ringkasan['kkm'])

@section('aksi')
    <a href="{{ route('admin.laporan-nilai.index', ['semester' => $semester->id_semester]) }}" class="ds-btn ds-btn--subtle ds-btn--sm">
        <i data-lucide="arrow-left" class="h-4 w-4"></i> Laporan
    </a>
@endsection

@section('konten')
@if ($terkunci)
    <div class="mb-5 border border-line border-l-2 border-l-clay bg-surface px-4 py-3 text-sm text-clay">
        <i data-lucide="lock" class="mr-1 inline h-3.5 w-3.5"></i> Nilai semester ini terkunci.
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total bobot" :nilai="$ringkasan['bobot_total'].'%'" ikon="pie-chart" :warna="$ringkasan['bobot_sesuai'] ? 'moss' : 'ochre'" />
    <x-stat-card label="Komponen" :nilai="$ringkasan['komponen']->count()" ikon="layers" warna="slateblue" />
    <x-stat-card label="Siswa" :nilai="$ringkasan['siswa']->count()" ikon="users" />
</div>

<div class="ds-card mt-6 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="ds-table min-w-full divide-y divide-line">
            <thead>
                <tr>
                    <th class="px-3 py-3">No</th>
                    <th class="px-3 py-3">NIS</th>
                    <th class="px-3 py-3">Nama</th>
                    @foreach ($ringkasan['komponen'] as $komponen)
                        <th class="px-3 py-3 text-center">{{ $komponen->jenis?->nama }} <span class="block font-mono text-[9.5px] font-normal normal-case tracking-normal text-ink-muted">{{ $komponen->bobot }}%</span></th>
                    @endforeach
                    <th class="px-3 py-3 text-center">Akhir</th>
                    <th class="px-3 py-3 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line bg-surface">
                @foreach ($ringkasan['baris'] as $baris)
                    <tr>
                        <td class="px-3 py-2.5 text-center font-mono text-[11px] text-ink-muted">{{ $loop->iteration }}</td>
                        <td class="px-3 py-2.5 font-mono text-[11px] text-ink-muted">{{ $baris['siswa']->nis }}</td>
                        <td class="px-3 py-2.5 text-[13px] text-ink">{{ $baris['siswa']->nama_lengkap }}</td>
                        @foreach ($baris['komponen'] as $detail)
                            <td class="px-3 py-2.5 text-center tabular-nums text-ink-soft">{{ $detail['skor'] ?? '—' }}</td>
                        @endforeach
                        <td class="px-3 py-2.5 text-center font-semibold tabular-nums text-ink">{{ $baris['nilai_akhir'] ?? '—' }}</td>
                        <td class="px-3 py-2.5 text-center">
                            @if ($baris['tuntas'] === null)
                                <x-badge teks="Belum ada" warna="bg-paper-deep text-ink-muted ring-line-strong" />
                            @elseif ($baris['tuntas'])
                                <x-badge teks="Tuntas" warna="bg-moss-soft text-moss ring-moss/25" />
                            @else
                                <x-badge teks="Belum tuntas" warna="bg-clay-soft text-clay ring-clay/25" />
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="ds-card mt-6 overflow-hidden">
    <div class="ds-card__head">
        <div>
            <p class="text-sm font-semibold text-ink">Riwayat perubahan nilai</p>
            <p class="mt-0.5 text-xs text-ink-muted">30 perubahan terakhir pada cakupan ini. Jejak lama tidak dihapus.</p>
        </div>
    </div>
    @if ($riwayat->isEmpty())
        <x-empty judul="Belum ada perubahan" pesan="Belum ada nilai yang diubah pada cakupan ini." ikon="history" />
    @else
        <div class="overflow-x-auto">
            <table class="ds-table min-w-full divide-y divide-line">
                <thead>
                    <tr>
                        <th class="px-4 py-2.5">Siswa</th>
                        <th class="px-3 py-2.5 text-center">Sebelum</th>
                        <th class="px-3 py-2.5 text-center">Sesudah</th>
                        <th class="px-3 py-2.5">Alasan</th>
                        <th class="px-3 py-2.5">Diubah oleh</th>
                        <th class="px-3 py-2.5">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-surface">
                    @foreach ($riwayat as $item)
                        <tr>
                            <td class="px-4 py-2.5 text-[12.5px] text-ink">{{ $item->nilai?->siswa?->nama_lengkap ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-center tabular-nums text-ink-muted">{{ $item->nilai_sebelumnya ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-center tabular-nums font-semibold text-ink">{{ $item->nilai_sesudahnya ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-xs text-ink-muted">{{ $item->alasan_perubahan ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-xs text-ink-soft">{{ $item->pengguna?->nama_pengguna ?? 'Sistem' }}</td>
                            <td class="px-3 py-2.5 text-xs text-ink-muted">{{ $item->waktu_perubahan?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
