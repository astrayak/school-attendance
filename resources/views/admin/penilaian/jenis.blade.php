@extends('layouts.app')

@section('judul', 'Jenis Penilaian')
@section('deskripsi', 'Kelola jenis penilaian yang dapat dipakai guru pada seluruh mata pelajaran.')

@section('konten')
<div class="grid gap-6 xl:grid-cols-[380px_1fr]">
    <div class="ds-card h-fit">
        <div class="ds-card__head">
            <p class="text-sm font-semibold text-ink">{{ $edit ? 'Ubah jenis penilaian' : 'Tambah jenis penilaian' }}</p>
        </div>
        <form method="POST" action="{{ $edit ? route('admin.jenis-penilaian.update', $edit) : route('admin.jenis-penilaian.store') }}" class="space-y-4">
            @csrf
            @if ($edit)
                @method('PUT')
            @endif

            <div>
                <label for="kode" class="ds-label">Kode <span class="text-clay">*</span></label>
                <input type="text" id="kode" name="kode" value="{{ old('kode', $edit?->kode) }}" class="ds-input" maxlength="30" required placeholder="tugas">
                <p class="form-help">Huruf kecil, angka, garis bawah, atau tanda hubung.</p>
                @error('kode') <p class="ds-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nama" class="ds-label">Nama <span class="text-clay">*</span></label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $edit?->nama) }}" class="ds-input" maxlength="80" required>
                @error('nama') <p class="ds-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="deskripsi" class="ds-label">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="2" class="ds-input" maxlength="255">{{ old('deskripsi', $edit?->deskripsi) }}</textarea>
                @error('deskripsi') <p class="ds-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="urutan" class="ds-label">Urutan tampil <span class="text-clay">*</span></label>
                <input type="number" id="urutan" name="urutan" value="{{ old('urutan', $edit?->urutan ?? 100) }}" min="0" max="999" class="ds-input" required>
                @error('urutan') <p class="ds-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <input type="hidden" name="status_aktif" value="0">
                <label class="flex items-center gap-2 text-sm text-ink-soft">
                    <input type="checkbox" name="status_aktif" value="1" class="h-4 w-4" @checked(old('status_aktif', $edit?->status_aktif ?? true))>
                    Aktif dan dapat dipilih guru
                </label>
                @error('status_aktif') <p class="ds-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="submit" class="ds-btn ds-btn--primary">{{ $edit ? 'Simpan Perubahan' : 'Tambah' }}</button>
                @if ($edit)
                    <a href="{{ route('admin.jenis-penilaian.index') }}" class="ds-btn ds-btn--ghost">Batal</a>
                @endif
            </div>
        </form>
    </div>

    <div class="ds-card overflow-hidden">
        <div class="ds-card__head">
            <p class="text-sm font-semibold text-ink">Daftar jenis penilaian</p>
            <p class="text-xs text-ink-muted">{{ $daftar->count() }} jenis</p>
        </div>
        <div class="overflow-x-auto">
            <table class="ds-table min-w-full divide-y divide-line">
                <thead>
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-3 py-3">Kode</th>
                        <th class="px-3 py-3 text-center">Urutan</th>
                        <th class="px-3 py-3 text-center">Komponen</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-3 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-surface">
                    @foreach ($daftar as $item)
                        <tr class="hover:bg-paper/70">
                            <td class="px-4 py-3">
                                <p class="text-[13px] font-medium text-ink">{{ $item->nama }}</p>
                                @if ($item->deskripsi)
                                    <p class="mt-0.5 text-[11px] text-ink-muted">{{ $item->deskripsi }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3 font-mono text-[11px] text-ink-muted">{{ $item->kode }}</td>
                            <td class="px-3 py-3 text-center font-mono text-[11px] text-ink-muted">{{ $item->urutan }}</td>
                            <td class="px-3 py-3 text-center font-mono text-[11px] text-ink-muted">{{ $item->komponen_count }}</td>
                            <td class="px-3 py-3 text-center">
                                <x-badge :teks="$item->status_aktif ? 'Aktif' : 'Nonaktif'" :warna="$item->status_aktif ? 'bg-moss-soft text-moss ring-moss/25' : 'bg-paper-deep text-ink-muted ring-line-strong'" />
                            </td>
                            <td class="px-3 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.jenis-penilaian.index', ['edit' => $item->id_jenis_penilaian]) }}" class="ds-btn ds-btn--ghost ds-btn--sm" title="Ubah">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.jenis-penilaian.status', $item) }}">
                                        @csrf
                                        <button type="submit" class="ds-btn ds-btn--ghost ds-btn--sm" title="{{ $item->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <i data-lucide="{{ $item->status_aktif ? 'toggle-right' : 'toggle-left' }}" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
