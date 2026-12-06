@extends('layouts.aplikasi')
@section('judul', $surat->exists ? 'Ubah surat masuk' : 'Catat surat masuk')
@section('keterangan', $surat->exists ? 'Nomor agenda '.$surat->nomor_agenda.' tahun '.$surat->tahun : 'Nomor agenda diberikan otomatis saat disimpan.')
@section('konten')
<form method="post" enctype="multipart/form-data" action="{{ $surat->exists ? route('masuk.update', $surat) : route('masuk.store') }}" class="panel panel-isi grid max-w-4xl gap-5 sm:grid-cols-2">
    @csrf @if ($surat->exists) @method('put') @endif
    <x-isian nama="nomor_surat" label="Nomor surat" :nilai="$surat->nomor_surat" required autofocus/>
    <x-isian nama="asal" label="Asal surat" :nilai="$surat->asal" required/>
    <div class="sm:col-span-2"><x-isian nama="perihal" label="Perihal" :nilai="$surat->perihal" required/></div>
    <x-isian nama="tanggal_surat" label="Tanggal surat" tipe="date" :nilai="$surat->tanggal_surat" required/>
    <x-isian nama="tanggal_terima" label="Tanggal diterima" tipe="date" :nilai="$surat->tanggal_terima" required/>
    <x-isian nama="sifat" label="Sifat" :pilihan="App\Models\SuratMasuk::SIFAT" :nilai="$surat->sifat" required/>
    <x-isian nama="klasifikasi_id" label="Klasifikasi" kosong="Tanpa klasifikasi" :pilihan="$klasifikasi->mapWithKeys(fn ($k) => [$k->id => $k->kode.' '.$k->nama])" :nilai="$surat->klasifikasi_id"/>
    <div class="sm:col-span-2"><x-isian nama="ringkasan" label="Ringkasan isi" tipe="textarea" :nilai="$surat->ringkasan"/></div>
    <div class="sm:col-span-2"><x-unggah/></div>
    <div class="flex gap-2 sm:col-span-2"><button class="btn btn-utama">{{ $surat->exists ? 'Simpan perubahan' : 'Simpan surat' }}</button><a class="btn" href="{{ $surat->exists ? route('masuk.show', $surat) : route('masuk.index') }}">Batal</a></div>
</form>
@endsection
