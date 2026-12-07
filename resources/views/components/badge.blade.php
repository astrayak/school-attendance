@props(['teks' => null, 'warna' => ''])
@php
    $varian = match (true) {
        str_contains($warna, 'moss') => 'ds-badge--success',
        str_contains($warna, 'ochre') => 'ds-badge--warning',
        str_contains($warna, 'clay') => 'ds-badge--danger',
        default => '',
    };
@endphp
<span {{ $attributes->merge(['class' => trim('ds-badge '.$varian)]) }}>{{ $teks ?? $slot }}</span>
