@extends('layouts.guest')

@section('judul', 'Masuk')

@section('konten')
<div class="ds-auth-shell">
    <div class="ds-auth-decor" aria-hidden="true">
        <span class="ds-auth-decor__item ds-auth-decor__item--solid" style="--x: 4%; --y: 18%; --s: 64px; --r: -6deg; --delay: -1.5s; --dur: 11s;">
            <i data-lucide="graduation-cap"></i>
        </span>
        <span class="ds-auth-decor__item ds-auth-decor__item--right" style="--x: 3%; --y: 48%; --s: 60px; --r: 6deg; --delay: -4s; --dur: 10s;">
            <i data-lucide="users"></i>
        </span>
        <span class="ds-auth-decor__item" style="--x: 8%; --y: 76%; --s: 48px; --r: -3deg; --delay: -7s; --dur: 12s;">
            <i data-lucide="scan-line"></i>
        </span>
    </div>

    <div class="ds-auth-card">
        <div class="ds-auth-main">
            <div class="ds-auth-head">
                <span class="ds-auth-mark">AS</span>
                <div>
                    <p class="ds-auth-brand">Absensi Sekolah</p>
                    <p class="ds-auth-brand-sub">Buku Induk Digital</p>
                </div>
            </div>

            <h1 class="ds-auth-title">Selamat datang kembali</h1>
            <p class="ds-auth-sub">Masuk menggunakan akun yang diberikan administrator sekolah.</p>

            @if (session('sukses'))
                <div role="status" class="mt-4 flex items-start gap-2.5 rounded-lg border border-moss/25 bg-moss-soft px-3.5 py-3 text-[12px] leading-relaxed text-ink">
                    <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-moss"></i>
                    <span>{{ session('sukses') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.proses') }}" class="ds-auth-form">
                @csrf

                <div class="ds-auth-field">
                    <label for="email" class="ds-auth-label">Email</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-muted">
                            <i data-lucide="mail" class="h-4 w-4"></i>
                        </span>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                            @error('email') aria-invalid="true" @enderror
                            class="ds-input pl-10!" placeholder="nama@sekolah.test">
                    </div>
                    @error('email')
                        <p class="ds-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ds-auth-field">
                    <label for="kata_sandi" class="ds-auth-label">Kata Sandi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-muted">
                            <i data-lucide="lock" class="h-4 w-4"></i>
                        </span>
                        <input id="kata_sandi" name="kata_sandi" type="password" required autocomplete="current-password"
                            @error('kata_sandi') aria-invalid="true" @enderror
                            class="ds-input pl-10!" placeholder="Masukkan kata sandi">
                    </div>
                    @error('kata_sandi')
                        <p class="ds-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ds-auth-row">
                    <label class="ds-auth-check">
                        <input type="checkbox" name="ingat_saya" value="1" @checked(old('ingat_saya'))>
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <button type="submit" class="ds-auth-submit">
                    Masuk ke sistem
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </button>
            </form>

            <div class="mt-6 border-t border-line pt-4">
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-ink-muted">Akun demo</p>
                    <span class="text-[10px] text-ink-muted">Kata sandi: password</span>
                </div>
                <dl class="mt-2 divide-y divide-line/70 text-[12px]">
                    @foreach ([
                        ['Admin', 'admin@sekolah.test'],
                        ['Guru', 'guru@sekolah.test'],
                        ['Siswa', 'siswa@sekolah.test'],
                    ] as $akun)
                        <div class="flex items-center justify-between gap-4 py-1.5">
                            <dt class="font-semibold text-ink-soft">{{ $akun[0] }}</dt>
                            <dd class="font-mono text-[11px] text-ink-muted">{{ $akun[1] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <p class="ds-auth-foot">QR Code hanya dapat dibuka oleh pemilik akun. Jangan bagikan kode kepada orang lain.</p>
        </div>

        <aside class="ds-auth-aside">
            <div class="ds-auth-aside-top">
                <span class="ds-auth-aside-mark">AS</span>
                <div>
                    <p class="ds-auth-aside-brand">Absensi Sekolah</p>
                    <p class="ds-auth-aside-meta">Tata kelola kehadiran</p>
                </div>
            </div>

            <div class="ds-auth-aside-body">
                <h2 class="ds-auth-aside-title">Setiap kehadiran tercatat pada barisnya.</h2>
                <ul class="ds-auth-facts">
                    <li>Jadwal dan sesi absensi dibuat otomatis mengikuti jadwal aktif.</li>
                    <li>QR Code diamankan dengan token ter-hash tanpa data pribadi.</li>
                    <li>Guru piket dan konfirmasi siswa tercatat beserta alasannya.</li>
                    <li>Rekap kehadiran tersedia untuk guru, siswa, dan administrator.</li>
                </ul>
            </div>

            <p class="ds-auth-aside-foot">Data tersimpan dengan jejak audit sekolah.</p>
        </aside>
    </div>
</div>
@endsection
