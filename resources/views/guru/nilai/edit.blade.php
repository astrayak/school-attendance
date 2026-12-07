@extends('layouts.app')

@section('judul', 'Ubah Penilaian')
@section('deskripsi', $penilaian->nama)

@section('konten')
<form method="POST" action="{{ route('guru.nilai.update', $penilaian) }}">
    @csrf
    @method('PUT')
    @include('guru.nilai._form')
</form>
@endsection
