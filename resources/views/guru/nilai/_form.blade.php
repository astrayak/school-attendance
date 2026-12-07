@php($penilaian = $penilaian ?? null)

<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <p class="text-sm font-semibold text-ink">Informasi penilaian</p>
                    <p class="mt-0.5 text-xs text-ink-muted">Penilaian selalu terikat pada mapel, kelas, dan semester yang Anda ampu.</p>
                </div>
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nama" class="form-label">Nama penilaian <span class="text-clay">*</span></label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $penilaian?->nama) }}" class="form-input" placeholder="Contoh: Tugas Persamaan Kuadrat" required maxlength="150">
                    @error('nama') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="id_mata_pelajaran" class="form-label">Mata pelajaran <span class="text-clay">*</span></label>
                    <select id="id_mata_pelajaran" name="id_mata_pelajaran" class="form-select" required>
                        <option value="">Pilih mata pelajaran</option>
                        @foreach ($penugasan->pluck('mataPelajaran')->filter()->unique('id_mata_pelajaran')->sortBy('nama_mata_pelajaran') as $mapel)
                            <option value="{{ $mapel->id_mata_pelajaran }}" @selected((string) old('id_mata_pelajaran', $penilaian?->id_mata_pelajaran) === (string) $mapel->id_mata_pelajaran)>
                                {{ $mapel->nama_mata_pelajaran }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_mata_pelajaran') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="id_kelas" class="form-label">Kelas <span class="text-clay">*</span></label>
                    <select id="id_kelas" name="id_kelas" class="form-select" required>
                        <option value="">Pilih kelas</option>
                        @foreach ($penugasan->pluck('kelas')->filter()->unique('id_kelas')->sortBy('nama_kelas') as $kelas)
                            <option value="{{ $kelas->id_kelas }}" @selected((string) old('id_kelas', $penilaian?->id_kelas) === (string) $kelas->id_kelas)>
                                {{ $kelas->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_kelas') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="id_semester" class="form-label">Semester <span class="text-clay">*</span></label>
                    <select id="id_semester" name="id_semester" class="form-select" required>
                        @foreach ($semesterList as $semester)
                            <option value="{{ $semester->id_semester }}" @selected((string) old('id_semester', $penilaian?->id_semester ?? $idSemester) === (string) $semester->id_semester)>
                                {{ ucfirst($semester->nama_semester) }} {{ $semester->tahunAjaran?->nama_tahun_ajaran }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_semester') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="id_jenis_penilaian" class="form-label">Jenis penilaian <span class="text-clay">*</span></label>
                    <select id="id_jenis_penilaian" name="id_jenis_penilaian" class="form-select" required>
                        <option value="">Pilih jenis</option>
                        @foreach ($jenis as $item)
                            <option
                                value="{{ $item->id_jenis_penilaian }}"
                                data-bobot="{{ $bobotKomponen->get($item->id_jenis_penilaian) }}"
                                @selected((string) old('id_jenis_penilaian', $penilaian?->komponen?->id_jenis_penilaian) === (string) $item->id_jenis_penilaian)
                            >
                                {{ $item->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_jenis_penilaian') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="bobot" class="form-label">Bobot komponen (%)</label>
                    <input type="number" step="0.01" min="0" max="100" id="bobot" name="bobot" value="{{ old('bobot', $penilaian?->komponen?->bobot ?? $bobotKomponen->first()) }}" class="form-input" placeholder="20">
                    <p class="form-help">Bobot berlaku untuk semua penilaian berjenis ini pada mapel/kelas/semester yang sama.</p>
                    @error('bobot') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tanggal_penilaian" class="form-label">Tanggal penilaian <span class="text-clay">*</span></label>
                    <input type="date" id="tanggal_penilaian" name="tanggal_penilaian" value="{{ old('tanggal_penilaian', $penilaian?->tanggal_penilaian?->toDateString() ?? now()->toDateString()) }}" class="form-input" required>
                    @error('tanggal_penilaian') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="batas_pengumpulan" class="form-label">Batas pengumpulan</label>
                    <input type="date" id="batas_pengumpulan" name="batas_pengumpulan" value="{{ old('batas_pengumpulan', $penilaian?->batas_pengumpulan?->toDateString()) }}" class="form-input">
                    @error('batas_pengumpulan') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="skor_maksimal" class="form-label">Skor maksimal <span class="text-clay">*</span></label>
                    <input type="number" step="0.01" min="1" max="1000" id="skor_maksimal" name="skor_maksimal" value="{{ old('skor_maksimal', $penilaian?->skor_maksimal ?? 100) }}" class="form-input" required>
                    <p class="form-help">Nilai dinormalisasi ke skala 100 saat dihitung.</p>
                    @error('skor_maksimal') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="form-label">Status <span class="text-clay">*</span></label>
                    <select id="status" name="status" class="form-select" required>
                        @foreach (\App\Models\Penilaian::STATUS as $kunci => $label)
                            <option value="{{ $kunci }}" @selected(old('status', $penilaian?->status ?? \App\Models\Penilaian::STATUS_BERLANGSUNG) === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="form-help">Draf dan berlangsung bisa diisi nilainya; hanya berlangsung dan selesai yang dihitung pada rekap.</p>
                    @error('status') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="deskripsi" class="form-label">Deskripsi / instruksi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" class="form-input" maxlength="2000">{{ old('deskripsi', $penilaian?->deskripsi) }}</textarea>
                    @error('deskripsi') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="card h-fit">
        <div class="card-header">
            <p class="text-sm font-semibold text-ink">Panduan singkat</p>
        </div>
        <div class="card-body space-y-3 text-[12.5px] leading-relaxed text-ink-soft">
            <p><strong class="text-ink">1. Pilih cakupan.</strong> Mapel, kelas, dan semester harus sesuai penugasan Anda.</p>
            <p><strong class="text-ink">2. Tentukan bobot.</strong> Total bobot seluruh komponen sebaiknya 100%. Nilai akhir dinormalisasi dari bobot yang tersedia.</p>
            <p><strong class="text-ink">3. Simpan sebagai draf.</strong> Isi nilai setelah siswa mengerjakan, lalu ubah status menjadi selesai dan publikasikan.</p>
            <p class="text-ink-muted">Nilai kosong tidak dianggap nol. Gunakan status “Tidak mengikuti” bila siswa memang tidak mengikuti penilaian.</p>
        </div>
    </div>
</div>

<div class="mt-6 flex flex-wrap items-center justify-end gap-3">
    <a href="{{ route('guru.nilai.index') }}" class="btn-secondary">Batal</a>
    <button type="submit" class="btn-primary">
        <i data-lucide="save" class="h-4 w-4"></i>
        {{ $penilaian ? 'Simpan Perubahan' : 'Simpan & Input Nilai' }}
    </button>
</div>

@push('skrip')
<script>
    (() => {
        const jenis = document.getElementById('id_jenis_penilaian');
        const bobot = document.getElementById('bobot');

        jenis?.addEventListener('change', () => {
            const nilai = jenis.selectedOptions[0]?.dataset.bobot;
            if (nilai !== undefined && nilai !== '') {
                bobot.value = Number(nilai).toString();
            }
        });
    })();
</script>
@endpush
