@extends('layouts.app')

@section('judul', 'Buat Penilaian')
@section('deskripsi', 'Tentukan cakupan, jenis, bobot, dan status penilaian baru.')

@section('konten')
<form method="POST" action="{{ route('guru.nilai.store') }}">
    @csrf
    @include('guru.nilai._form')
</form>
@endsection
