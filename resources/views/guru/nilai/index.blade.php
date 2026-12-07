@extends('layouts.app')

@section('judul', 'Penilaian')
@section('deskripsi', 'Kelola penilaian, bobot komponen, dan pengisian nilai untuk kelas yang Anda ampu.')

@section('aksi')
    <a href="{{ route('guru.nilai.create') }}" class="btn-primary btn-sm">
        <i data-lucide="plus" class="h-4 w-4"></i> Buat Penilaian
    </a>
@endsection

@section('konten')
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" action="{{ route('guru.nilai.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <select name="semester" class="form-select">
                @foreach ($semesterList as $item)
                    <option value="{{ $item->id_semester }}" @selected((string) $idSemester === (string) $item->id_semester)>
                        {{ ucfirst($item->nama_semester) }} {{ $item->tahunAjaran?->nama_tahun_ajaran }}
                    </option>
                @endforeach
            </select>
            <select name="kelas" class="form-select">
                <option value="">Semua kelas</option>
                @foreach ($kelas as $item)
                    <option value="{{ $item->id_kelas }}" @selected((string) $idKelas === (string) $item->id_kelas)>{{ $item->nama_kelas }}</option>
                @endforeach
            </select>
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach (\App\Models\Penilaian::STATUS as $kunci => $label)
                    <option value="{{ $kunci }}" @selected($status === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn-secondary">Filter</button>
                <a href="{{ route('guru.nilai.index') }}" class="btn-ghost">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="card-header">
        <div>
            <p class="text-sm font-semibold text-ink">Daftar penilaian</p>
            <p class="mt-0.5 text-xs text-ink-muted">{{ $daftar->total() }} penilaian · bobot diambil dari komponen jenis penilaian</p>
        </div>
        <a href="{{ route('guru.nilai.rekap', ['semester' => $idSemester]) }}" class="btn-secondary btn-sm">
            <i data-lucide="bar-chart-3" class="h-4 w-4"></i> Rekap Nilai
        </a>
    </div>

    @if ($daftar->isEmpty())
        <x-empty judul="Belum ada penilaian" pesan="Buat penilaian pertama untuk kelas yang Anda ampu." ikon="clipboard-list">
            <a href="{{ route('guru.nilai.create') }}" class="btn-primary btn-sm">Buat penilaian</a>
        </x-empty>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-3">Penilaian</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3 text-center">Bobot</th>
                        <th class="px-4 py-3 text-center">Terisi</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-surface">
                    @foreach ($daftar as $item)
                        @php($totalSiswa = $jumlahSiswa[$item->id_kelas] ?? 0)
                        @php($bobot = (float) ($item->komponen?->bobot ?? 0))
                        <tr class="hover:bg-paper/70">
                            <td class="px-5 py-3">
                                <p class="text-sm font-semibold text-ink">{{ $item->nama }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted">
                                    {{ $item->mataPelajaran?->nama_mata_pelajaran }} · {{ $item->komponen?->jenis?->nama }}
                                </p>
                            </td>
                            <td class="table-cell">{{ $item->kelas?->nama_kelas }}</td>
                            <td class="table-cell">{{ $item->tanggal_penilaian?->format('d/m/Y') }}</td>
                            <td class="table-cell text-center tabular-nums">{{ rtrim(rtrim(number_format($bobot, 2, ',', '.'), '0'), ',') }}%</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-20 overflow-hidden bg-paper-deep">
                                        <div class="h-full bg-moss" style="width: {{ $totalSiswa > 0 ? min(100, round($item->terisi / $totalSiswa * 100)) : 0 }}%"></div>
                                    </div>
                                    <span class="font-mono text-[10.5px] text-ink-muted">{{ $item->terisi }}/{{ $totalSiswa }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-badge :teks="\App\Models\Penilaian::STATUS[$item->status] ?? $item->status" :warna="match($item->status) {
                                        'berlangsung' => 'bg-ochre-soft text-ochre ring-ochre/25',
                                        'selesai' => 'bg-moss-soft text-moss ring-moss/25',
                                        'arsip' => 'bg-slateblue-soft text-slateblue ring-slateblue/25',
                                        default => 'bg-paper-deep text-ink-muted ring-line-strong',
                                    }" />
                                    @if ($item->dipublikasikan)
                                        <x-badge teks="Terpublikasi" warna="bg-moss-soft text-moss ring-moss/25" />
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('guru.nilai.input', $item) }}" class="btn-ghost btn-sm" title="Input nilai">
                                        <i data-lucide="list-checks" class="h-3.5 w-3.5"></i>
                                    </a>
                                    <a href="{{ route('guru.nilai.edit', $item) }}" class="btn-ghost btn-sm" title="Ubah penilaian">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line px-5 py-3">{{ $daftar->links() }}</div>
    @endif
</div>

@if ($penugasan->isEmpty())
    <div class="mt-6 border border-line border-l-2 border-l-ochre bg-surface px-4 py-3 text-sm text-ink-soft">
        Anda belum memiliki penugasan mengajar aktif pada semester ini. Hubungi administrator untuk menetapkan penugasan guru.
    </div>
@endif
@endsection
