@extends('layouts.app')

@section('judul', 'Akademik '.$siswa->nama_lengkap)
@section('deskripsi', $kelas->nama_kelas.' · '.ucfirst($semester->nama_semester).' '.$semester->tahunAjaran?->nama_tahun_ajaran)

@section('aksi')
    <a href="{{ route('guru.nilai.rekap', ['semester' => $semester->id_semester]) }}" class="ds-btn ds-btn--subtle ds-btn--sm">
        <i data-lucide="arrow-left" class="h-4 w-4"></i> Rekap
    </a>
@endsection

@section('konten')
@php($nilaiAkhir = $daftar->pluck('ringkasan.nilai_akhir')->filter(fn ($angka) => $angka !== null))
@php($tuntas = $daftar->filter(fn ($item) => ($item['ringkasan']['tuntas'] ?? null) === true)->count())

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Rata-rata nilai" :nilai="$nilaiAkhir->isEmpty() ? '—' : round((float) $nilaiAkhir->avg(), 2)" ikon="sigma" />
    <x-stat-card label="Mata pelajaran" :nilai="$daftar->count()" ikon="book-open" warna="slateblue" />
    <x-stat-card label="Tuntas" :nilai="$tuntas" ikon="check-circle" warna="moss" />
    <x-stat-card label="KKM" :nilai="rtrim(rtrim(number_format((float) $kkm, 2, ',', '.'), '0'), ',')" ikon="target" warna="ochre" />
</div>

<div class="ds-card mt-6">
    <div class="flex flex-wrap items-center gap-3">
        <x-avatar :nama="$siswa->nama_lengkap" ukuran="lg" />
        <div>
            <p class="font-serif text-lg font-semibold text-ink">{{ $siswa->nama_lengkap }}</p>
            <p class="mt-0.5 font-mono text-[11px] text-ink-muted">NIS {{ $siswa->nis }} · {{ $kelas->nama_kelas }}</p>
        </div>
        <form method="GET" action="{{ route('guru.nilai.siswa', $siswa) }}" class="ml-auto">
            <select name="semester" class="ds-select !py-1.5 !text-xs" onchange="this.form.submit()">
                @foreach ($semesterList as $item)
                    <option value="{{ $item->id_semester }}" @selected((string) $semester->id_semester === (string) $item->id_semester)>
                        {{ ucfirst($item->nama_semester) }} {{ $item->tahunAjaran?->nama_tahun_ajaran }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>
</div>

@forelse ($daftar as $item)
    @php($baris = $item['ringkasan'])
    <div class="ds-card mt-5">
        <div class="ds-card__head">
            <div>
                <p class="text-sm font-semibold text-ink">{{ $item['mata_pelajaran']->nama_mata_pelajaran }}</p>
                <p class="mt-0.5 text-xs text-ink-muted">
                    {{ $item['komponen']->count() }} komponen · total bobot {{ $item['bobot_total'] }}%
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if (! $item['bobot_sesuai'])
                    <x-badge teks="Bobot belum 100%" warna="bg-ochre-soft text-ochre ring-ochre/25" />
                @endif
                @if ($baris['nilai_akhir'] === null)
                    <x-badge teks="Belum ada nilai" warna="bg-paper-deep text-ink-muted ring-line-strong" />
                @else
                    <span class="font-serif text-2xl font-semibold tabular-nums text-ink">{{ rtrim(rtrim(number_format((float) $baris['nilai_akhir'], 2, ',', '.'), '0'), ',') }}</span>
                    <x-badge :teks="$baris['tuntas'] ? 'Tuntas' : 'Belum tuntas'" :warna="$baris['tuntas'] ? 'bg-moss-soft text-moss ring-moss/25' : 'bg-clay-soft text-clay ring-clay/25'" />
                @endif
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="ds-table min-w-full divide-y divide-line">
                <thead>
                    <tr>
                        <th class="px-4 py-2.5">Komponen</th>
                        <th class="px-3 py-2.5">Penilaian</th>
                        <th class="px-3 py-2.5 text-center">Tanggal</th>
                        <th class="px-3 py-2.5 text-center">Nilai</th>
                        <th class="px-3 py-2.5 text-center">Normalisasi</th>
                        <th class="px-3 py-2.5">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-surface">
                    @forelse ($baris['komponen'] as $detail)
                        @php($pertama = true)
                        @foreach ($detail['rincian'] as $rincian)
                            <tr>
                                <td class="px-4 py-2 text-xs text-ink-soft">
                                    @if ($pertama)
                                        {{ $detail['komponen']->jenis?->nama }}
                                        <span class="font-mono text-[10px] text-ink-muted">({{ $detail['bobot'] }}%)</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-[12.5px] text-ink">{{ $rincian['penilaian']->nama }}</td>
                                <td class="px-3 py-2 text-center text-xs text-ink-muted">{{ $rincian['penilaian']->tanggal_penilaian?->format('d/m/Y') }}</td>
                                <td class="px-3 py-2 text-center tabular-nums text-ink">{{ $rincian['nilai_efektif'] ?? '—' }}</td>
                                <td class="px-3 py-2 text-center tabular-nums text-ink-soft">{{ $rincian['normalisasi'] ?? '—' }}</td>
                                <td class="px-3 py-2 text-xs text-ink-muted">
                                    {{ $rincian['nilai']?->catatan ?? '—' }}
                                    @if ($rincian['status'] === \App\Models\NilaiSiswa::STATUS_TIDAK_MENGIKUTI)
                                        <span class="ml-1 text-clay">(tidak mengikuti)</span>
                                    @endif
                                </td>
                            </tr>
                            @php($pertama = false)
                        @endforeach
                        @if (empty($detail['rincian']))
                            <tr>
                                <td class="px-4 py-2 text-xs text-ink-soft">{{ $detail['komponen']->jenis?->nama }} <span class="font-mono text-[10px] text-ink-muted">({{ $detail['bobot'] }}%)</span></td>
                                <td colspan="5" class="px-3 py-2 text-xs text-ink-muted">Belum ada penilaian pada komponen ini.</td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-xs text-ink-muted">Belum ada komponen penilaian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="ds-card mt-6">
        <x-empty judul="Belum ada data nilai" pesan="Belum ada penilaian pada kelas dan semester ini." ikon="graduation-cap" />
    </div>
@endforelse
@endsection
