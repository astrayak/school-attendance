@extends('layouts.app')

@section('judul', 'Laporan Nilai')
@section('deskripsi', 'Pantau kelengkapan dan ketercapaian nilai seluruh mata pelajaran dan kelas.')

@section('konten')
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.laporan-nilai.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <select name="semester" class="form-select">
                @foreach ($semesterList as $item)
                    <option value="{{ $item->id_semester }}" @selected($idSemester === (int) $item->id_semester)>
                        {{ ucfirst($item->nama_semester) }} {{ $item->tahunAjaran?->nama_tahun_ajaran }}
                    </option>
                @endforeach
            </select>
            <select name="mapel" class="form-select">
                <option value="">Semua mata pelajaran</option>
                @foreach ($mapelList as $item)
                    <option value="{{ $item->id_mata_pelajaran }}" @selected((string) $idMapel === (string) $item->id_mata_pelajaran)>{{ $item->nama_mata_pelajaran }}</option>
                @endforeach
            </select>
            <select name="kelas" class="form-select">
                <option value="">Semua kelas</option>
                @foreach ($kelasList as $item)
                    <option value="{{ $item->id_kelas }}" @selected((string) $idKelas === (string) $item->id_kelas)>{{ $item->nama_kelas }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary">Tampilkan</button>
        </form>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-header">
        <p class="text-sm font-semibold text-ink">Ringkasan per mata pelajaran & kelas</p>
        <p class="text-xs text-ink-muted">{{ $baris->count() }} cakupan</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-line">
            <thead class="table-head">
                <tr>
                    <th class="px-4 py-3">Mata pelajaran</th>
                    <th class="px-3 py-3">Kelas</th>
                    <th class="px-3 py-3 text-center">Penilaian</th>
                    <th class="px-3 py-3 text-center">Siswa</th>
                    <th class="px-3 py-3 text-center">Bobot</th>
                    <th class="px-3 py-3 text-center">Rata-rata</th>
                    <th class="px-3 py-3 text-center">Tuntas</th>
                    <th class="px-3 py-3 text-center">Belum</th>
                    <th class="px-3 py-3 text-center">Belum lengkap</th>
                    <th class="px-3 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line bg-surface">
                @forelse ($baris as $item)
                    <tr class="hover:bg-paper/70">
                        <td class="px-4 py-3 text-[13px] font-medium text-ink">{{ $item['mata_pelajaran']->nama_mata_pelajaran }}</td>
                        <td class="px-3 py-3 text-[12.5px] text-ink-soft">{{ $item['kelas']->nama_kelas }}</td>
                        <td class="px-3 py-3 text-center font-mono text-[11px] text-ink-muted">{{ $item['jumlah_penilaian'] }}</td>
                        <td class="px-3 py-3 text-center font-mono text-[11px] text-ink-muted">{{ $item['jumlah_siswa'] }}</td>
                        <td class="px-3 py-3 text-center">
                            <x-badge :teks="$item['bobot_total'].'%'" :warna="$item['bobot_sesuai'] ? 'bg-moss-soft text-moss ring-moss/25' : 'bg-ochre-soft text-ochre ring-ochre/25'" />
                        </td>
                        <td class="px-3 py-3 text-center tabular-nums text-ink">{{ $item['rata_rata'] ?? '—' }}</td>
                        <td class="px-3 py-3 text-center tabular-nums text-moss">{{ $item['tuntas'] }}</td>
                        <td class="px-3 py-3 text-center tabular-nums text-clay">{{ $item['belum_tuntas'] }}</td>
                        <td class="px-3 py-3 text-center tabular-nums text-ochre">{{ $item['belum_lengkap'] }}</td>
                        <td class="px-3 py-3 text-right">
                            <a
                                href="{{ route('admin.laporan-nilai.detail', ['semester' => $idSemester, 'mapel' => $item['mata_pelajaran']->id_mata_pelajaran, 'kelas' => $item['kelas']->id_kelas]) }}"
                                class="btn-ghost btn-sm"
                                title="Lihat detail"
                            >
                                <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-5 py-10 text-center text-sm text-ink-muted">Belum ada penilaian pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
