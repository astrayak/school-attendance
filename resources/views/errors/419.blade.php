@extends('layouts.guest')

@section('judul', 'Sesi Berakhir')

@section('konten')
<div class="ds-auth-shell">
    <div class="w-full max-w-[560px]">
        <div class="ds-auth-head">
            <span class="ds-auth-mark">AS</span>
            <div>
                <p class="ds-auth-brand">Absensi Sekolah</p>
                <p class="ds-auth-brand-sub">Buku Induk Digital</p>
            </div>
        </div>

        <section class="ds-card">
            <span class="ds-badge ds-badge--warning">419 &middot; Sesi berakhir</span>
            <h1 class="ds-page-title mt-4">Sesi Anda sudah berakhir</h1>
            <p class="mt-3 text-sm leading-relaxed text-ink-soft">
                Halaman ini terlalu lama dibiarkan terbuka, atau sesi Anda sudah diperbarui
                di tab lain. Data yang belum sempat dikirim tidak tersimpan.
            </p>

            <div class="ds-toolbar mt-6">
                <a href="/login" class="ds-btn ds-btn--primary">Masuk kembali</a>
                <a href="/dashboard" class="ds-btn ds-btn--subtle">Ke dashboard</a>
            </div>

            <div class="mt-6 rounded-xl border border-line bg-paper-deep px-4 py-3 text-xs leading-relaxed text-ink-muted">
                <strong class="font-semibold text-ink-soft">Tips:</strong> gunakan satu tab saat mengisi formulir, dan hindari
                membiarkan halaman terbuka lebih dari 8 jam. Setelah masuk kembali, ulangi
                pengisian dari awal agar data tersimpan.
            </div>
        </section>

        <p class="mt-4 text-center font-mono text-[10px] uppercase tracking-[0.12em] text-ink-muted">
            Kode 419 &middot; Token keamanan (CSRF) tidak cocok
        </p>
    </div>
</div>
@endsection
