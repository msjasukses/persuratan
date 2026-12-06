@extends('layouts.aplikasi')
@section('judul', 'Buku agenda')
@section('keterangan', $dari->translatedFormat('j F Y').' sampai '.$sampai->translatedFormat('j F Y'))
@section('aksi')@foreach (['pdf' => 'Cetak PDF', 'csv' => 'Unduh Excel (CSV)'] as $k => $v)<a class="btn" @if ($k === 'pdf') target="_blank" @endif href="{{ route('laporan', ['jenis' => $jenis, 'dari' => $dari->format('Y-m-d'), 'sampai' => $sampai->format('Y-m-d'), 'unduh' => $k]) }}">{{ $v }}</a>@endforeach @endsection
@section('konten')
<div class="panel">
    <form class="flex flex-wrap items-end gap-3 border-b border-garis p-4">
        <div><label class="label" for="jenis">Jenis</label><select class="input" id="jenis" name="jenis"><option value="masuk">Surat masuk</option><option value="keluar" @selected($jenis === 'keluar')>Surat keluar</option></select></div>
        <div><label class="label" for="dari">Dari</label><input class="input" type="date" id="dari" name="dari" value="{{ $dari->format('Y-m-d') }}"></div><div><label class="label" for="sampai">Sampai</label><input class="input" type="date" id="sampai" name="sampai" value="{{ $sampai->format('Y-m-d') }}"></div><button class="btn btn-utama">Tampilkan</button></form>
    <div class="overflow-x-auto"><table class="tabel angka"><thead><tr>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead><tbody>
        @forelse ($baris as $b)<tr>@foreach ($b as $v)<td>{{ $v }}</td>@endforeach</tr>@empty<tr><td colspan="8" class="py-10! text-center text-redup">Tidak ada surat pada rentang tanggal ini.</td></tr>@endforelse</tbody></table></div>
</div>
@endsection
