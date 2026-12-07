@extends('layouts.app')

@section('judul', 'Nilai Saya')
@section('deskripsi', 'Nilai yang sudah dipublikasikan oleh guru untuk semester berjalan.')

@section('konten')
@if (! $kelas || ! $semester)
    <div class="card">
        <x-empty judul="Belum ada data akademik" pesan="Kelas atau semester aktif belum ditetapkan. Hubungi wali kelas atau administrator." ikon="graduation-cap" />
    </div>
@else
    <div class="card mb-6">
        <div class="card-body flex flex-wrap items-center gap-4">
            <x-avatar :nama="$siswa->nama_lengkap" ukuran="lg" />
            <div>
                <p class="font-serif text-lg font-semibold text-ink">{{ $siswa->nama_lengkap }}</p>
                <p class="mt-0.5 font-mono text-[11px] text-ink-muted">NIS {{ $siswa->nis }} · {{ $kelas->nama_kelas }}</p>
            </div>
            <div class="ml-auto text-right">
                <p class="font-mono text-[9.5px] uppercase tracking-[0.14em] text-ink-muted">Semester</p>
                <p class="mt-1 text-sm font-semibold text-ink">{{ ucfirst($semester->nama_semester) }} {{ $semester->tahunAjaran?->nama_tahun_ajaran }}</p>
            </div>
        </div>
    </div>

    @forelse ($daftar as $item)
        @php($baris = $item['ringkasan'])
        <div class="card mb-4">
            <div class="card-header">
                <div>
                    <p class="text-sm font-semibold text-ink">{{ $item['mata_pelajaran']->nama_mata_pelajaran }}</p>
                    <p class="mt-0.5 text-xs text-ink-muted">{{ $item['penilaian']->count() }} penilaian dipublikasikan · KKM {{ $item['kkm'] }}</p>
                </div>
                <div class="text-right">
                    <p class="font-mono text-[9.5px] uppercase tracking-[0.14em] text-ink-muted">Nilai akhir</p>
                    <p class="mt-0.5 font-serif text-2xl font-semibold tabular-nums text-ink">{{ $baris['nilai_akhir'] ?? '—' }}</p>
                    @if (($baris['tuntas'] ?? null) !== null)
                        <x-badge :teks="$baris['tuntas'] ? 'Tuntas' : 'Belum tuntas'" :warna="$baris['tuntas'] ? 'bg-moss-soft text-moss ring-moss/25' : 'bg-clay-soft text-clay ring-clay/25'" />
                    @endif
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line">
                    <thead class="table-head">
                        <tr>
                            <th class="px-4 py-2.5">Penilaian</th>
                            <th class="px-3 py-2.5 text-center">Tanggal</th>
                            <th class="px-3 py-2.5 text-center">Nilai</th>
                            <th class="px-3 py-2.5">Catatan guru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($item['komponen'] as $detail)
                            @foreach ($detail['rincian'] as $rincian)
                                <tr>
                                    <td class="px-4 py-2.5 text-[12.5px] text-ink">
                                        {{ $rincian['penilaian']->nama }}
                                        <span class="font-mono text-[10px] text-ink-muted">({{ $detail['komponen']->jenis?->nama }})</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-center text-xs text-ink-muted">{{ $rincian['penilaian']->tanggal_penilaian?->format('d/m/Y') }}</td>
                                    <td class="px-3 py-2.5 text-center tabular-nums text-ink">{{ $rincian['nilai_efektif'] ?? '—' }}</td>
                                    <td class="px-3 py-2.5 text-xs text-ink-muted">{{ $rincian['nilai']?->catatan ?? '—' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="card">
            <x-empty judul="Belum ada nilai dipublikasikan" pesan="Guru belum mempublikasikan nilai untuk kelas Anda pada semester ini." ikon="inbox" />
        </div>
    @endforelse

    @if ($belumAda->isNotEmpty())
        <div class="mt-6 border border-line bg-surface px-4 py-3 text-xs leading-relaxed text-ink-muted">
            Menunggu publikasi nilai: {{ $belumAda->pluck('nama_mata_pelajaran')->implode(', ') }}.
        </div>
    @endif
@endif
@endsection
