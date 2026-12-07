@extends('layouts.app')

@section('judul', $penilaian->nama)
@section('deskripsi', $penilaian->mataPelajaran?->nama_mata_pelajaran.' · '.$penilaian->kelas?->nama_kelas.' · '.ucfirst($penilaian->semester?->nama_semester).' '.$penilaian->semester?->tahunAjaran?->nama_tahun_ajaran)

@section('aksi')
    <a href="{{ route('guru.nilai.index') }}" class="ds-btn ds-btn--subtle ds-btn--sm">
        <i data-lucide="arrow-left" class="h-4 w-4"></i> Daftar Nilai
    </a>
    <a href="{{ route('guru.nilai.edit', $penilaian) }}" class="ds-btn ds-btn--subtle ds-btn--sm">
        <i data-lucide="settings-2" class="h-4 w-4"></i> Ubah
    </a>
@endsection

@section('konten')
<div class="ds-card mb-6">
    <div class="grid gap-4 lg:grid-cols-[1fr_auto]">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
                <p class="font-mono text-[9.5px] uppercase tracking-[0.14em] text-ink-muted">Jenis</p>
                <p class="mt-1 text-sm font-semibold text-ink">{{ $penilaian->komponen?->jenis?->nama ?? '—' }}</p>
            </div>
            <div>
                <p class="font-mono text-[9.5px] uppercase tracking-[0.14em] text-ink-muted">Bobot</p>
                <p class="mt-1 text-sm font-semibold tabular-nums text-ink">{{ rtrim(rtrim(number_format((float) ($penilaian->komponen?->bobot ?? 0), 2, ',', '.'), '0'), ',') }}%</p>
            </div>
            <div>
                <p class="font-mono text-[9.5px] uppercase tracking-[0.14em] text-ink-muted">Skor maksimal</p>
                <p class="mt-1 text-sm font-semibold tabular-nums text-ink">{{ rtrim(rtrim(number_format((float) $penilaian->skor_maksimal, 2, ',', '.'), '0'), ',') }}</p>
            </div>
            <div>
                <p class="font-mono text-[9.5px] uppercase tracking-[0.14em] text-ink-muted">Tanggal</p>
                <p class="mt-1 text-sm font-semibold text-ink">{{ $penilaian->tanggal_penilaian?->format('d/m/Y') }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-start gap-2">
            <x-badge :teks="\App\Models\Penilaian::STATUS[$penilaian->status] ?? $penilaian->status" :warna="match($penilaian->status) {
                'berlangsung' => 'bg-ochre-soft text-ochre ring-ochre/25',
                'selesai' => 'bg-moss-soft text-moss ring-moss/25',
                'arsip' => 'bg-slateblue-soft text-slateblue ring-slateblue/25',
                default => 'bg-paper-deep text-ink-muted ring-line-strong',
            }" />
            @if ($penilaian->dipublikasikan)
                <x-badge teks="Terpublikasi" warna="bg-moss-soft text-moss ring-moss/25" />
            @else
                <x-badge teks="Belum dipublikasi" warna="bg-paper-deep text-ink-muted ring-line-strong" />
            @endif

            <form method="POST" action="{{ route('guru.nilai.publikasi', $penilaian) }}">
                @csrf
                <button type="submit" class="ds-btn ds-btn--ghost ds-btn--sm">
                    <i data-lucide="{{ $penilaian->dipublikasikan ? 'eye-off' : 'send' }}" class="h-3.5 w-3.5"></i>
                    {{ $penilaian->dipublikasikan ? 'Tarik publikasi' : 'Publikasikan' }}
                </button>
            </form>

            <form method="POST" action="{{ route('guru.nilai.status', $penilaian) }}" class="flex items-center gap-2">
                @csrf
                <select name="status" class="ds-select !py-1.5 !text-xs">
                    @foreach (\App\Models\Penilaian::STATUS as $kunci => $label)
                        <option value="{{ $kunci }}" @selected($penilaian->status === $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ds-btn ds-btn--ghost ds-btn--sm">Simpan status</button>
            </form>
        </div>
    </div>

    @if ($terkunci)
        <div class="border-t border-line border-l-2 border-l-clay bg-clay-soft/40 px-5 py-3 text-sm text-clay">
            <i data-lucide="lock" class="mr-1 inline h-3.5 w-3.5"></i>
            Nilai semester ini dikunci administrator. Perubahan nilai tidak dapat disimpan sampai kunci dibuka.
        </div>
    @elseif (! $bisaUbah)
        <div class="border-t border-line border-l-2 border-l-ochre bg-ochre-soft/30 px-5 py-3 text-sm text-ink-soft">
            Status penilaian “{{ \App\Models\Penilaian::STATUS[$penilaian->status] }}” — ubah status menjadi Draf/Berlangsung untuk mengedit nilai.
        </div>
    @elseif ($penilaian->status === \App\Models\Penilaian::STATUS_DRAF)
        <div class="border-t border-line border-l-2 border-l-ochre bg-ochre-soft/30 px-5 py-3 text-sm text-ink-soft">
            Penilaian masih draf — nilai tersimpan, tetapi belum dihitung pada rekap dan nilai akhir sampai status diubah menjadi Berlangsung atau Selesai.
        </div>
    @endif
</div>

<div class="grid gap-4 sm:grid-cols-4">
    <x-stat-card label="Siswa" :nilai="$siswa->count()" ikon="users" />
    <x-stat-card label="Sudah dinilai" :nilai="$ringkasanStatus['dinilai']" ikon="check-circle" />
    <x-stat-card label="Remedial" :nilai="$ringkasanStatus['remedial']" ikon="refresh-ccw" />
    <x-stat-card label="Tidak mengikuti" :nilai="$ringkasanStatus['tidak_mengikuti']" ikon="user-x" />
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1fr_320px]">
    <div class="ds-card overflow-hidden">
        <div class="ds-card__head">
            <div>
                <p class="text-sm font-semibold text-ink">Input nilai</p>
                <p class="mt-0.5 text-xs text-ink-muted">Tekan Enter atau panah bawah untuk pindah siswa. Skala 0–{{ rtrim(rtrim(number_format((float) $penilaian->skor_maksimal, 2, ',', '.'), '0'), ',') }}.</p>
            </div>
            <input type="search" id="cari-siswa" class="ds-input !w-44 !py-1.5 !text-xs" placeholder="Cari siswa…">
        </div>

        <form method="POST" action="{{ route('guru.nilai.simpan', $penilaian) }}" id="form-nilai">
            @csrf
            <div class="overflow-x-auto">
                <table class="ds-table min-w-full divide-y divide-line" id="tabel-nilai">
                    <thead>
                        <tr>
                            <th class="w-10 px-3 py-3">No</th>
                            <th class="px-4 py-3">Nama siswa</th>
                            <th class="w-24 px-3 py-3">Nilai</th>
                            <th class="w-44 px-3 py-3">Status</th>
                            <th class="px-3 py-3">Catatan</th>
                            <th class="w-14 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @forelse ($siswa as $index => $murid)
                            @php($cell = $catatan->get($murid->id_siswa))
                            @php($status = $cell?->status_nilai ?? \App\Models\NilaiSiswa::STATUS_BELUM)
                            <tr class="baris-siswa hover:bg-paper/70" data-nama="{{ strtolower($murid->nama_lengkap.' '.$murid->nis) }}">
                                <td class="px-3 py-2 text-center font-mono text-[11px] text-ink-muted">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2">
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :nama="$murid->nama_lengkap" kelas="h-7 w-7 text-[10px]" />
                                        <div class="min-w-0">
                                            <p class="truncate text-[13px] font-medium text-ink">{{ $murid->nama_lengkap }}</p>
                                            <p class="font-mono text-[10px] text-ink-muted">{{ $murid->nis }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="{{ $penilaian->skor_maksimal }}"
                                        name="nilai[{{ $murid->id_siswa }}][nilai]"
                                        value="{{ old('nilai.'.$murid->id_siswa.'.nilai', $cell?->nilai) }}"
                                        class="ds-input nilai-input !py-1.5 !text-center tabular-nums"
                                        inputmode="decimal"
                                        data-status-target="status-{{ $murid->id_siswa }}"
                                        @disabled(! $bisaUbah)
                                    >
                                </td>
                                <td class="px-3 py-2">
                                    <select name="nilai[{{ $murid->id_siswa }}][status]" id="status-{{ $murid->id_siswa }}" class="ds-select status-nilai !py-1.5 !text-xs" @disabled(! $bisaUbah)>
                                        <option value="belum" @selected($status === 'belum')>Belum dinilai</option>
                                        <option value="dinilai" @selected($status === 'dinilai')>Dinilai</option>
                                        <option value="tidak_mengikuti" @selected($status === 'tidak_mengikuti')>Tidak mengikuti</option>
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" name="nilai[{{ $murid->id_siswa }}][catatan]" value="{{ old('nilai.'.$murid->id_siswa.'.catatan', $cell?->catatan) }}" maxlength="255" class="ds-input !py-1.5 !text-xs" placeholder="Opsional" @disabled(! $bisaUbah)>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    @if ($cell && $cell->remedial->isNotEmpty())
                                        <span class="inline-flex h-5 w-5 items-center justify-center bg-slateblue-soft font-mono text-[9.5px] font-semibold text-slateblue" title="Pernah remedial">{{ $cell->remedial->count() }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-ink-muted">Belum ada siswa aktif pada kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($bisaUbah)
                <div class="sticky bottom-0 flex flex-wrap items-center gap-3 border-t border-line bg-surface/95 px-5 py-3 backdrop-blur">
                    <div class="flex flex-1 items-center gap-2">
                        <input type="text" name="alasan" value="{{ old('alasan') }}" maxlength="255" class="ds-input !py-1.5 !text-xs sm:!w-72" placeholder="Alasan perubahan (opsional, tercatat di riwayat)">
                        <span class="hidden font-mono text-[10.5px] text-ink-muted sm:inline" id="ringkasan-terisi"></span>
                    </div>
                    <button type="submit" class="ds-btn ds-btn--primary">
                        <i data-lucide="save" class="h-4 w-4"></i> Simpan Semua Nilai
                    </button>
                </div>
            @endif
        </form>
    </div>

    <div class="space-y-6">
        <div class="ds-card">
            <div class="ds-card__head">
                <p class="text-sm font-semibold text-ink">Riwayat perubahan</p>
            </div>
            <div>
                @if ($riwayat->isEmpty())
                    <p class="text-xs text-ink-muted">Belum ada perubahan nilai yang tercatat.</p>
                @else
                    <ol class="space-y-3">
                        @foreach ($riwayat as $catatanRiwayat)
                            <li class="border-l border-line pl-3">
                                <p class="text-[12px] font-medium text-ink">{{ $catatanRiwayat->nilai?->siswa?->nama_lengkap ?? 'Siswa' }}</p>
                                <p class="mt-0.5 font-mono text-[10.5px] text-ink-muted">
                                    {{ $catatanRiwayat->nilai_sebelumnya ?? '—' }} → {{ $catatanRiwayat->nilai_sesudahnya ?? '—' }}
                                    · {{ $catatanRiwayat->pengguna?->nama_pengguna ?? 'Sistem' }}
                                </p>
                                <p class="text-[10.5px] text-ink-muted">{{ $catatanRiwayat->waktu_perubahan?->format('d/m/Y H:i') }}</p>
                                @if ($catatanRiwayat->alasan_perubahan)
                                    <p class="mt-0.5 text-[10.5px] italic text-ink-muted">“{{ $catatanRiwayat->alasan_perubahan }}”</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($catatan->isNotEmpty())
    <div class="ds-card mt-6 overflow-hidden">
        <div class="ds-card__head">
            <div>
                <p class="text-sm font-semibold text-ink">Remedial & perbaikan nilai</p>
                <p class="mt-0.5 text-xs text-ink-muted">Nilai lama tetap tersimpan. Kebijakan nilai efektif mengikuti pengaturan sekolah.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="ds-table min-w-full divide-y divide-line">
                <thead>
                    <tr>
                        <th class="px-4 py-3">Siswa</th>
                        <th class="px-3 py-3 text-center">Nilai asli</th>
                        <th class="px-3 py-3 text-center">Nilai efektif</th>
                        <th class="px-3 py-3">Riwayat</th>
                        <th class="px-3 py-3">Catat remedial</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-surface">
                    @foreach ($siswa as $murid)
                        @php($cell = $catatan->get($murid->id_siswa))
                        @continue(! $cell)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="text-[13px] font-medium text-ink">{{ $murid->nama_lengkap }}</p>
                                <p class="font-mono text-[10px] text-ink-muted">{{ $murid->nis }}</p>
                            </td>
                            <td class="px-3 py-3 text-center tabular-nums">{{ $cell->nilai ?? '—' }}</td>
                            <td class="px-3 py-3 text-center font-semibold tabular-nums text-ink">{{ $efektif[$murid->id_siswa] ?? '—' }}</td>
                            <td class="px-3 py-3 text-xs text-ink-muted">
                                @forelse ($cell->remedial as $remedial)
                                    <span class="mr-1 inline-block bg-paper px-1.5 py-0.5 font-mono text-[10px]">{{ $remedial->nilai_remedial }}</span>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td class="px-3 py-3">
                                <form method="POST" action="{{ route('guru.nilai.remedial', [$penilaian, $cell]) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="number" step="0.01" min="0" max="{{ $penilaian->skor_maksimal }}" name="nilai_remedial" class="ds-input !w-20 !py-1 !text-center !text-xs" placeholder="Nilai" required>
                                    <input type="date" name="tanggal_remedial" value="{{ now()->toDateString() }}" class="ds-input !w-36 !py-1 !text-xs">
                                    <input type="text" name="catatan" maxlength="255" class="ds-input !w-40 !py-1 !text-xs" placeholder="Catatan">
                                    <button type="submit" class="ds-btn ds-btn--subtle ds-btn--sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('skrip')
<script>
    (() => {
        const tabel = document.getElementById('tabel-nilai');
        if (! tabel) return;

        const inputs = [...tabel.querySelectorAll('.nilai-input')];
        const statuses = [...tabel.querySelectorAll('.status-nilai')];
        const cari = document.getElementById('cari-siswa');
        const ringkasan = document.getElementById('ringkasan-terisi');

        const perbaruiRingkasan = () => {
            if (! ringkasan) return;
            const terisi = statuses.filter((s) => s.value !== 'belum').length;
            ringkasan.textContent = `${terisi}/${statuses.length} terisi`;
        };

        inputs.forEach((input, index) => {
            input.addEventListener('input', () => {
                const status = document.getElementById(input.dataset.statusTarget);
                if (status && input.value !== '' && status.value === 'belum') {
                    status.value = 'dinilai';
                }
                perbaruiRingkasan();
            });

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === 'ArrowDown') {
                    event.preventDefault();
                    inputs[index + 1]?.focus();
                    inputs[index + 1]?.select();
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    inputs[index - 1]?.focus();
                    inputs[index - 1]?.select();
                }
            });
        });

        statuses.forEach((status) => {
            status.addEventListener('change', perbaruiRingkasan);
        });

        cari?.addEventListener('input', () => {
            const kata = cari.value.trim().toLowerCase();
            tabel.querySelectorAll('.baris-siswa').forEach((baris) => {
                baris.hidden = kata !== '' && ! baris.dataset.nama.includes(kata);
            });
        });

        perbaruiRingkasan();
    })();
</script>
@endpush
