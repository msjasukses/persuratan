@extends('layouts.aplikasi')
@section('judul', $surat->perihal)
@section('keterangan', 'Untuk '.$surat->tujuan)
@section('aksi')
    <a class="btn" target="_blank" href="{{ route('keluar.pdf', $surat) }}">{{ $surat->nomor_surat ? 'Cetak surat' : 'Pratinjau PDF' }}</a>
    @can('kelola')@if ($surat->bisaDiubah())
        <a class="btn" href="{{ route('keluar.edit', $surat) }}">Ubah</a>
        <form method="post" action="{{ route('keluar.destroy', $surat) }}" onsubmit="return confirm('Hapus draf surat ini?')">@csrf @method('delete')<button class="btn btn-bahaya">Hapus</button></form>
        <form method="post" action="{{ route('keluar.ajukan', $surat) }}">@csrf @method('put')<button class="btn btn-utama">Ajukan persetujuan</button></form>
    @endif @endcan
@endsection
@section('konten')
<div class="grid items-start gap-6 lg:grid-cols-3">
    <div class="grid gap-6 lg:col-span-2">
        @if ($surat->catatan)<div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900"><b>{{ $surat->status === 'batal' ? 'Alasan pembatalan' : 'Catatan revisi' }}:</b> {{ $surat->catatan }}</div>@endif
        @if ($surat->status === 'diajukan')@can('setujui')
            <section class="panel panel-isi flex flex-wrap items-start gap-3">
                <p class="basis-full">Periksa isi surat. Setelah disetujui, surat diberi nomor dan isinya tidak dapat diubah.</p>
                <form method="post" action="{{ route('keluar.setujui', $surat) }}">@csrf @method('put')<button class="btn btn-utama">Setujui surat</button></form>
                <details class="flex-1"><summary class="btn list-none">Minta revisi</summary><form method="post" action="{{ route('keluar.revisi', $surat) }}" class="mt-3 grid gap-2">@csrf @method('put')
                    <label class="label mb-0" for="rev">Yang perlu diperbaiki</label><textarea class="input" id="rev" name="catatan" rows="2" required></textarea><div><button class="btn">Kirim catatan</button></div></form></details>
            </section>
        @endcan @endif
        <section class="panel panel-isi">
            <x-status :nilai="$surat->status" :label="App\Models\SuratKeluar::STATUS[$surat->status]"/>
            <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                @foreach (['Nomor surat' => $surat->nomor_surat ?? 'Diberikan setelah disetujui', 'Tanggal surat' => $surat->tanggal_surat->translatedFormat('j F Y'), 'Klasifikasi' => $surat->klasifikasi->kode.' '.$surat->klasifikasi->nama,
                    'Sifat' => App\Models\SuratMasuk::SIFAT[$surat->sifat], 'Dibuat oleh' => $surat->pembuat->name, 'Pemohon' => $surat->permohonan?->pemohon->name] as $k => $v)
                    @if ($v)<div><dt class="text-redup">{{ $k }}</dt><dd class="angka font-semibold break-words">{{ $v }}</dd></div>@endif
                @endforeach
            </dl>
        </section>
        <section class="panel"><div class="panel-kepala"><h2>Isi surat</h2></div><div class="lembar min-h-0!">{!! $surat->isi !!}</div></section>
        @if ($surat->status === 'disetujui')@can('setujui')
            <details class="text-sm"><summary class="font-semibold text-red-700">Batalkan surat ini</summary><form method="post" action="{{ route('keluar.batal', $surat) }}" class="panel panel-isi mt-3 grid gap-2">@csrf @method('put')
                <p>Nomor surat tetap tercatat dan halaman verifikasi akan menyatakan surat dibatalkan.</p><label class="label mb-0" for="btl">Alasan pembatalan</label><textarea class="input" id="btl" name="catatan" rows="2" required></textarea><div><button class="btn btn-bahaya">Batalkan surat</button></div></form></details>
        @endcan @endif
    </div>
    <div class="grid gap-6"><x-arsip :surat="$surat">
        @can('kelola')<form method="post" enctype="multipart/form-data" action="{{ route('keluar.berkas', $surat) }}" class="grid gap-3 border-t border-garis p-5">@csrf<x-unggah required/><div><button class="btn">Unggah berkas</button></div></form>@endcan
    </x-arsip></div>
</div>
@endsection
