@extends('layouts.aplikasi')
@section('judul', 'Klasifikasi')
@section('keterangan', 'Kode yang dipakai pada nomor surat.')
@section('konten')
<form method="post" action="{{ route('klasifikasi.store') }}" class="panel panel-isi mb-6 flex flex-wrap items-end gap-3">@csrf
    <div class="w-32"><label class="label" for="kode">Kode</label><input class="input" id="kode" name="kode" required maxlength="30"></div>
    <div class="min-w-52 flex-1"><label class="label" for="nama">Nama</label><input class="input" id="nama" name="nama" required></div><button class="btn btn-utama">Tambah</button></form>
<ul class="panel divide-y divide-garis">@foreach ($daftar as $k)
    <li class="flex flex-wrap items-center gap-2 px-5 py-2.5"><form method="post" action="{{ route('klasifikasi.update', $k) }}" class="flex flex-1 flex-wrap gap-2">@csrf @method('put')
        <input class="input angka w-32" name="kode" value="{{ $k->kode }}" aria-label="Kode" required><input class="input min-w-48 flex-1" name="nama" value="{{ $k->nama }}" aria-label="Nama" required><button class="btn">Simpan</button></form>
        <form method="post" action="{{ route('klasifikasi.destroy', $k) }}" onsubmit="return confirm('Hapus klasifikasi ini?')">@csrf @method('delete')<button class="btn btn-bahaya">Hapus</button></form></li>
@endforeach</ul>
@endsection
