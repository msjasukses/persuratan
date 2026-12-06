@extends('layouts.publik')
@section('judul', 'Verifikasi surat')
@section('konten')
<div class="panel p-7">
    @if (! $surat)
        <h1>Surat tidak ditemukan</h1><p class="mt-2 text-redup">Kode ini tidak terdaftar. Pastikan kode QR dipindai utuh, atau tanyakan langsung ke sekolah.</p>
    @else
        <x-status :nilai="$surat->status" :label="$surat->status === 'batal' ? 'Surat sudah dibatalkan' : 'Surat asli dan berlaku'"/>
        <h1 class="mt-3">{{ $surat->cap['sekolah'] }}</h1>
        <dl class="mt-5 grid gap-4 text-sm">
            @foreach (['Nomor surat' => $surat->nomor_surat, 'Tanggal' => $surat->tanggal_surat->translatedFormat('j F Y'),
                'Perihal' => $surat->sifat === 'rahasia' ? 'Tidak ditampilkan (rahasia)' : $surat->perihal, 'Ditandatangani oleh' => $surat->cap['nama']] as $k => $v)
                <div><dt class="text-redup">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <p class="mt-5 border-t border-garis pt-4 text-sm text-redup">Cocokkan keterangan di atas dengan surat yang Anda terima.</p>
    @endif
</div>
@endsection
