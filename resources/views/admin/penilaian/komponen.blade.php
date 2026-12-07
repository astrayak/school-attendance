@extends('layouts.app')

@section('judul', 'Komponen & Bobot Nilai')
@section('deskripsi', 'Atur bobot tiap jenis penilaian per mata pelajaran, kelas, dan semester.')

@section('konten')
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.komponen-penilaian.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <select name="semester" class="form-select">
                @foreach ($semesterList as $item)
                    <option value="{{ $item->id_semester }}" @selected($idSemester === (int) $item->id_semester)>
                        {{ ucfirst($item->nama_semester) }} {{ $item->tahunAjaran?->nama_tahun_ajaran }}
                    </option>
                @endforeach
            </select>
            <select name="kelas" class="form-select">
                @foreach ($kelasList as $item)
                    <option value="{{ $item->id_kelas }}" @selected($idKelas === (int) $item->id_kelas)>{{ $item->nama_kelas }}</option>
                @endforeach
            </select>
            <select name="mapel" class="form-select">
                @foreach ($mapelList as $item)
                    <option value="{{ $item->id_mata_pelajaran }}" @selected($idMapel === (int) $item->id_mata_pelajaran)>{{ $item->nama_mata_pelajaran }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary">Tampilkan</button>
        </form>
    </div>
</div>

@if ($terkunci)
    <div class="mb-5 border border-line border-l-2 border-l-clay bg-surface px-4 py-3 text-sm text-clay">
        <i data-lucide="lock" class="mr-1 inline h-3.5 w-3.5"></i>
        Semester ini dikunci. Bobot komponen tidak dapat diubah sampai kunci dibuka.
    </div>
@endif

<div class="card">
    <div class="card-header">
        <div>
            <p class="text-sm font-semibold text-ink">Bobot komponen</p>
            <p class="mt-0.5 text-xs text-ink-muted">Total bobot sebaiknya 100%. Nilai akhir dinormalisasi dari bobot yang terisi.</p>
        </div>
        <x-badge :teks="'Total '.$total.'%'" :warna="abs($total - 100) < 0.01 ? 'bg-moss-soft text-moss ring-moss/25' : 'bg-ochre-soft text-ochre ring-ochre/25'" />
    </div>

    <form method="POST" action="{{ route('admin.komponen-penilaian.store') }}">
        @csrf
        <input type="hidden" name="id_semester" value="{{ $idSemester }}">
        <input type="hidden" name="id_kelas" value="{{ $idKelas }}">
        <input type="hidden" name="id_mata_pelajaran" value="{{ $idMapel }}">

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="table-head">
                    <tr>
                        <th class="px-4 py-3">Jenis penilaian</th>
                        <th class="px-3 py-3">Deskripsi</th>
                        <th class="w-32 px-3 py-3 text-center">Bobot (%)</th>
                        <th class="w-28 px-3 py-3 text-center">Penilaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-surface">
                    @foreach ($jenis as $item)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="text-[13px] font-medium text-ink">{{ $item->nama }}</p>
                                <p class="font-mono text-[10px] text-ink-muted">{{ $item->kode }}</p>
                            </td>
                            <td class="px-3 py-3 text-xs text-ink-muted">{{ $item->deskripsi ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <input
                                    type="number" step="0.01" min="0" max="100"
                                    name="bobot[{{ $item->id_jenis_penilaian }}]"
                                    value="{{ old('bobot.'.$item->id_jenis_penilaian, $bobot->get($item->id_jenis_penilaian) ?? 0) }}"
                                    class="form-input bobot-input !py-1.5 !text-center tabular-nums"
                                    @disabled($terkunci)
                                >
                            </td>
                            <td class="px-3 py-3 text-center font-mono text-[11px] text-ink-muted">
                                {{ $komponen->firstWhere('id_jenis_penilaian', $item->id_jenis_penilaian)?->penilaian_count ?? 0 }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @unless ($terkunci)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3">
                <p class="font-mono text-[11px] text-ink-muted">Total: <span id="total-bobot">{{ $total }}</span>%</p>
                <button type="submit" class="btn-primary">
                    <i data-lucide="save" class="h-4 w-4"></i> Simpan Bobot
                </button>
            </div>
        @endunless
    </form>
</div>

@push('skrip')
<script>
    (() => {
        const inputs = [...document.querySelectorAll('.bobot-input')];
        const total = document.getElementById('total-bobot');
        if (! inputs.length || ! total) return;

        const hitung = () => {
            total.textContent = inputs.reduce((jumlah, input) => jumlah + (parseFloat(input.value) || 0), 0).toFixed(2);
        };

        inputs.forEach((input) => input.addEventListener('input', hitung));
    })();
</script>
@endpush
@endsection
