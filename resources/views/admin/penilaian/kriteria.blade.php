@extends('layouts.app')

@section('judul', 'Kriteria Ketuntasan')
@section('deskripsi', 'Atur KKM/KKTP per semester, mata pelajaran, dan kelas. KKM bawaan: '.rtrim(rtrim(number_format((float) $kkmBawaan, 2, ',', '.'), '0'), ',').'.')

@section('konten')
<div class="grid gap-6 xl:grid-cols-[380px_1fr]">
    <div class="card h-fit">
        <div class="card-header">
            <p class="text-sm font-semibold text-ink">{{ $edit ? 'Ubah kriteria' : 'Tambah kriteria' }}</p>
        </div>
        <form method="POST" action="{{ route('admin.kriteria-penilaian.store') }}" class="card-body space-y-4">
            @csrf
            <div>
                <label for="id_semester" class="form-label">Semester <span class="text-clay">*</span></label>
                <select id="id_semester" name="id_semester" class="form-select" required>
                    @foreach ($semesterList as $item)
                        <option value="{{ $item->id_semester }}" @selected((string) old('id_semester', $edit?->id_semester) === (string) $item->id_semester)>
                            {{ ucfirst($item->nama_semester) }} {{ $item->tahunAjaran?->nama_tahun_ajaran }}
                        </option>
                    @endforeach
                </select>
                @error('id_semester') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="id_mata_pelajaran" class="form-label">Mata pelajaran</label>
                <select id="id_mata_pelajaran" name="id_mata_pelajaran" class="form-select">
                    <option value="">Semua mata pelajaran</option>
                    @foreach ($mapelList as $item)
                        <option value="{{ $item->id_mata_pelajaran }}" @selected((string) old('id_mata_pelajaran', $edit?->id_mata_pelajaran) === (string) $item->id_mata_pelajaran)>{{ $item->nama_mata_pelajaran }}</option>
                    @endforeach
                </select>
                @error('id_mata_pelajaran') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="id_kelas" class="form-label">Kelas</label>
                <select id="id_kelas" name="id_kelas" class="form-select">
                    <option value="">Semua kelas</option>
                    @foreach ($kelasList as $item)
                        <option value="{{ $item->id_kelas }}" @selected((string) old('id_kelas', $edit?->id_kelas) === (string) $item->id_kelas)>{{ $item->nama_kelas }}</option>
                    @endforeach
                </select>
                @error('id_kelas') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nilai_kkm" class="form-label">Nilai KKM <span class="text-clay">*</span></label>
                <input type="number" step="0.01" min="0" max="100" id="nilai_kkm" name="nilai_kkm" value="{{ old('nilai_kkm', $edit?->nilai_kkm ?? $kkmBawaan) }}" class="form-input" required>
                @error('nilai_kkm') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="deskripsi" class="form-label">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="2" class="form-input" maxlength="255">{{ old('deskripsi', $edit?->deskripsi) }}</textarea>
                @error('deskripsi') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn-primary">Simpan Kriteria</button>
            <p class="text-[11px] leading-relaxed text-ink-muted">
                Prioritas: mapel + kelas → mapel → kelas → semester → KKM bawaan.
            </p>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <p class="text-sm font-semibold text-ink">Daftar kriteria</p>
            <p class="text-xs text-ink-muted">{{ $daftar->total() }} kriteria</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="table-head">
                    <tr>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-3 py-3">Mata pelajaran</th>
                        <th class="px-3 py-3">Kelas</th>
                        <th class="px-3 py-3 text-center">KKM</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-3 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-surface">
                    @forelse ($daftar as $item)
                        <tr>
                            <td class="px-4 py-3 text-[12.5px] text-ink">
                                {{ ucfirst($item->semester?->nama_semester) }} {{ $item->semester?->tahunAjaran?->nama_tahun_ajaran }}
                            </td>
                            <td class="px-3 py-3 text-[12.5px] text-ink">{{ $item->mataPelajaran?->nama_mata_pelajaran ?? 'Semua' }}</td>
                            <td class="px-3 py-3 text-[12.5px] text-ink">{{ $item->kelas?->nama_kelas ?? 'Semua' }}</td>
                            <td class="px-3 py-3 text-center font-semibold tabular-nums text-ink">{{ $item->nilai_kkm }}</td>
                            <td class="px-3 py-3 text-center">
                                <x-badge :teks="$item->status_aktif ? 'Aktif' : 'Nonaktif'" :warna="$item->status_aktif ? 'bg-moss-soft text-moss ring-moss/25' : 'bg-paper-deep text-ink-muted ring-line-strong'" />
                            </td>
                            <td class="px-3 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.kriteria-penilaian.index', ['edit' => $item->id_kriteria]) }}" class="btn-ghost btn-sm" title="Ubah">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.kriteria-penilaian.status', $item) }}">
                                        @csrf
                                        <button type="submit" class="btn-ghost btn-sm" title="{{ $item->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <i data-lucide="{{ $item->status_aktif ? 'toggle-right' : 'toggle-left' }}" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-ink-muted">Belum ada kriteria khusus. Nilai KKM bawaan yang dipakai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-line px-5 py-3">{{ $daftar->links() }}</div>
    </div>
</div>
@endsection
