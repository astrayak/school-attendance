@extends('layouts.app')

@section('judul', 'Kunci Nilai')
@section('deskripsi', 'Kunci nilai per semester agar guru tidak dapat mengubah nilai setelah periode berakhir.')

@section('konten')
<div class="ds-card overflow-hidden">
    <div class="ds-card__head">
        <div>
            <p class="text-sm font-semibold text-ink">Periode nilai</p>
            <p class="mt-0.5 text-xs text-ink-muted">Mengunci semester berlaku untuk seluruh mata pelajaran, kelas, dan guru.</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="ds-table min-w-full divide-y divide-line">
            <thead>
                <tr>
                    <th class="px-4 py-3">Semester</th>
                    <th class="px-3 py-3 text-center">Penugasan</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Catatan terakhir</th>
                    <th class="px-3 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line bg-surface">
                @foreach ($daftar as $item)
                    @php($kunciItem = $kunci->get($item->id_semester))
                    <tr>
                        <td class="px-4 py-3">
                            <p class="text-[13px] font-medium text-ink">{{ ucfirst($item->nama_semester) }} {{ $item->tahunAjaran?->nama_tahun_ajaran }}</p>
                            <p class="font-mono text-[10.5px] text-ink-muted">{{ $item->tanggal_mulai?->format('d/m/Y') }} – {{ $item->tanggal_selesai?->format('d/m/Y') }}</p>
                        </td>
                        <td class="px-3 py-3 text-center font-mono text-[11px] text-ink-muted">{{ $item->jumlah_penugasan }}</td>
                        <td class="px-3 py-3">
                            <x-badge :teks="$kunciItem?->terkunci ? 'Terkunci' : 'Terbuka'" :warna="$kunciItem?->terkunci ? 'bg-clay-soft text-clay ring-clay/25' : 'bg-moss-soft text-moss ring-moss/25'" />
                            @if ($kunciItem?->terkunci && $kunciItem->terkunci_pada)
                                <p class="mt-1 text-[10.5px] text-ink-muted">{{ $kunciItem->terkunci_pada->format('d/m/Y H:i') }} · {{ $kunciItem->penggunaTerakhir?->nama_pengguna }}</p>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-xs text-ink-muted">{{ $kunciItem?->catatan ?? '—' }}</td>
                        <td class="px-3 py-3">
                            <form method="POST" action="{{ route('admin.kunci-nilai.toggle', $item) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @unless ($kunciItem?->terkunci)
                                    <input type="text" name="catatan" maxlength="255" class="ds-input !w-48 !py-1 !text-xs" placeholder="Alasan mengunci" required>
                                @else
                                    <input type="text" name="catatan" maxlength="255" class="ds-input !w-48 !py-1 !text-xs" placeholder="Catatan membuka (opsional)">
                                @endunless
                                <button type="submit" class="{{ $kunciItem?->terkunci ? 'ds-btn ds-btn--subtle' : 'ds-btn ds-btn--primary' }} ds-btn--sm">
                                    <i data-lucide="{{ $kunciItem?->terkunci ? 'lock-open' : 'lock' }}" class="h-3.5 w-3.5"></i>
                                    {{ $kunciItem?->terkunci ? 'Buka Kunci' : 'Kunci' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5 border border-line bg-surface px-4 py-3 text-xs leading-relaxed text-ink-muted">
    Saat nilai dikunci, penyimpanan nilai, perubahan bobot, publikasi, dan remedial ditolak di backend.
    Riwayat perubahan nilai tetap tersimpan dan dapat diaudit administrator.
</div>
@endsection
