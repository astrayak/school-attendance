@extends('layouts.app')

@section('judul', 'Rekap Nilai')
@section('deskripsi', 'Ringkasan nilai akhir, ketercapaian, dan kelengkapan penilaian satu kelas.')

@section('aksi')
    <a href="{{ route('guru.nilai.rekap.cetak', ['semester' => $semester->id_semester, 'mapel' => $idMapel, 'kelas' => $idKelas]) }}" target="_blank" class="ds-btn ds-btn--subtle ds-btn--sm">
        <i data-lucide="printer" class="h-4 w-4"></i> Cetak
    </a>
    <a href="{{ route('guru.nilai.rekap.ekspor', ['semester' => $semester->id_semester, 'mapel' => $idMapel, 'kelas' => $idKelas]) }}" class="ds-btn ds-btn--primary ds-btn--sm">
        <i data-lucide="download" class="h-4 w-4"></i> Ekspor CSV
    </a>
@endsection

@section('konten')
<div class="ds-card mb-6">
    <div>
        <form method="GET" action="{{ route('guru.nilai.rekap') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <select name="semester" class="ds-select">
                @foreach ($semesterList as $item)
                    <option value="{{ $item->id_semester }}" @selected((string) $semester->id_semester === (string) $item->id_semester)>
                        {{ ucfirst($item->nama_semester) }} {{ $item->tahunAjaran?->nama_tahun_ajaran }}
                    </option>
                @endforeach
            </select>
            <select name="mapel" class="ds-select">
                @foreach ($mapel as $item)
                    <option value="{{ $item->id_mata_pelajaran }}" @selected((string) $idMapel === (string) $item->id_mata_pelajaran)>{{ $item->nama_mata_pelajaran }}</option>
                @endforeach
            </select>
            <select name="kelas" class="ds-select">
                @foreach ($kelas as $item)
                    <option value="{{ $item->id_kelas }}" @selected((string) $idKelas === (string) $item->id_kelas)>{{ $item->nama_kelas }}</option>
                @endforeach
            </select>
            <button type="submit" class="ds-btn ds-btn--subtle">Tampilkan</button>
        </form>
    </div>
</div>

<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="font-serif text-xl font-semibold text-ink">{{ $mapelTerpilih?->nama_mata_pelajaran }}</h2>
        <p class="mt-0.5 text-xs text-ink-muted">
            {{ $kelasTerpilih?->nama_kelas }} · {{ ucfirst($semester->nama_semester) }} {{ $semester->tahunAjaran?->nama_tahun_ajaran }}
            · KKM {{ rtrim(rtrim(number_format((float) $ringkasan['kkm'], 2, ',', '.'), '0'), ',') }}
        </p>
    </div>
    <x-badge
        :teks="$ringkasan['bobot_sesuai'] ? 'Bobot 100%' : 'Bobot '.rtrim(rtrim(number_format((float) $ringkasan['bobot_total'], 2, ',', '.'), '0'), ',').'%'"
        :warna="$ringkasan['bobot_sesuai'] ? 'bg-moss-soft text-moss ring-moss/25' : 'bg-ochre-soft text-ochre ring-ochre/25'"
    />
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Rata-rata kelas" :nilai="$statistik['rata_rata'] ?? '—'" ikon="sigma" />
    <x-stat-card label="Nilai tertinggi" :nilai="$statistik['tertinggi'] ?? '—'" ikon="trending-up" warna="moss" />
    <x-stat-card label="Nilai terendah" :nilai="$statistik['terendah'] ?? '—'" ikon="trending-down" warna="clay" />
    <x-stat-card label="Tuntas / belum" :nilai="$statistik['tuntas'].' / '.$statistik['belum_tuntas']" ikon="target" warna="ochre" :keterangan="$statistik['belum_lengkap'].' siswa belum lengkap nilainya'" />
</div>

@if (! $ringkasan['bobot_sesuai'])
    <div class="mt-5 border border-line border-l-2 border-l-ochre bg-surface px-4 py-3 text-sm text-ink-soft">
        Total bobot komponen {{ rtrim(rtrim(number_format((float) $ringkasan['bobot_total'], 2, ',', '.'), '0'), ',') }}%.
        Nilai akhir dihitung dengan normalisasi bobot yang terisi; lengkapi bobot agar mencapai 100% melalui administrator.
    </div>
@endif

<div class="ds-card mt-6 overflow-hidden">
    <div class="ds-card__head">
        <div>
            <p class="text-sm font-semibold text-ink">Nilai akhir per siswa</p>
            <p class="text-xs text-ink-muted">{{ $ringkasan['siswa']->count() }} siswa</p>
        </div>
        <input type="search" id="cari-rekap" class="ds-input !w-48 !py-1.5 !text-xs" placeholder="Cari nama atau NIS…">
    </div>
    <div class="overflow-x-auto">
        <table class="ds-table min-w-full divide-y divide-line">
            <thead>
                <tr>
                    <th class="px-3 py-3">No</th>
                    <th class="px-3 py-3">NIS</th>
                    <th class="px-3 py-3">Nama siswa</th>
                    @foreach ($ringkasan['komponen'] as $komponen)
                        <th class="px-3 py-3 text-center">
                            {{ $komponen->jenis?->nama }}
                            <span class="block font-mono text-[9.5px] font-normal normal-case tracking-normal text-ink-muted">{{ $komponen->bobot }}%</span>
                        </th>
                    @endforeach
                    <th class="px-3 py-3 text-center">Akhir</th>
                    <th class="px-3 py-3 text-center">Status</th>
                    <th class="px-3 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line bg-surface">
                @forelse ($ringkasan['baris'] as $muridId => $baris)
                    <tr class="baris-rekap hover:bg-paper/70" data-nama="{{ strtolower($baris['siswa']->nama_lengkap.' '.$baris['siswa']->nis) }}">
                        <td class="px-3 py-2.5 text-center font-mono text-[11px] text-ink-muted">{{ $loop->iteration }}</td>
                        <td class="px-3 py-2.5 font-mono text-[11px] text-ink-muted">{{ $baris['siswa']->nis }}</td>
                        <td class="px-3 py-2.5 text-[13px] font-medium text-ink">{{ $baris['siswa']->nama_lengkap }}</td>
                        @foreach ($baris['komponen'] as $detail)
                            <td class="px-3 py-2.5 text-center tabular-nums {{ $detail['skor'] === null ? 'text-ink-muted' : 'text-ink' }}">
                                {{ $detail['skor'] === null ? '—' : rtrim(rtrim(number_format((float) $detail['skor'], 2, ',', '.'), '0'), ',') }}
                            </td>
                        @endforeach
                        <td class="px-3 py-2.5 text-center font-semibold tabular-nums text-ink">
                            {{ $baris['nilai_akhir'] === null ? '—' : rtrim(rtrim(number_format((float) $baris['nilai_akhir'], 2, ',', '.'), '0'), ',') }}
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            @if ($baris['tuntas'] === null)
                                <x-badge teks="Belum ada" warna="bg-paper-deep text-ink-muted ring-line-strong" />
                            @elseif ($baris['tuntas'])
                                <x-badge teks="Tuntas" warna="bg-moss-soft text-moss ring-moss/25" />
                            @else
                                <x-badge teks="Belum tuntas" warna="bg-clay-soft text-clay ring-clay/25" />
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-right">
                            <a href="{{ route('guru.nilai.siswa', ['siswa' => $muridId, 'semester' => $semester->id_semester]) }}" class="ds-btn ds-btn--ghost ds-btn--sm" title="Detail akademik siswa">
                                <i data-lucide="user-round-search" class="h-3.5 w-3.5"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $ringkasan['komponen']->count() + 6 }}" class="px-5 py-10 text-center text-sm text-ink-muted">Belum ada siswa pada kelas ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('skrip')
<script>
    (() => {
        const cari = document.getElementById('cari-rekap');
        if (! cari) return;

        cari.addEventListener('input', () => {
            const kata = cari.value.trim().toLowerCase();
            document.querySelectorAll('.baris-rekap').forEach((baris) => {
                baris.hidden = kata !== '' && ! baris.dataset.nama.includes(kata);
            });
        });
    })();
</script>
@endpush
