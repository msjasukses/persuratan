@extends('layouts.aplikasi')
@section('judul', 'Ubah kata sandi')
@section('konten')
<form method="post" class="panel panel-isi grid max-w-lg gap-5">@csrf @method('put')
    <x-isian nama="sandi_lama" label="Kata sandi lama" tipe="password" required autocomplete="current-password"/>
    <x-isian nama="sandi_baru" label="Kata sandi baru" tipe="password" required minlength="8" autocomplete="new-password" bantuan="Minimal 8 karakter."/>
    <x-isian nama="sandi_baru_confirmation" label="Ulangi kata sandi baru" tipe="password" required autocomplete="new-password"/>
    <div><button class="btn btn-utama">Simpan kata sandi</button></div>
</form>
@endsection
