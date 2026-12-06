@extends('layouts.aplikasi')
@section('judul', 'Disposisi saya')
@section('keterangan', 'Surat yang diteruskan kepada Anda untuk ditindaklanjuti.')
@section('konten')
<div class="panel">
    <div class="panel-kepala justify-start!"><a href="{{ route('disposisi.index') }}" @class(['btn', 'btn-utama' => ! $selesai])>Berjalan</a><a href="{{ route('disposisi.index', ['selesai' => 1]) }}" @class(['btn', 'btn-utama' => $selesai])>Selesai</a></div>
    <ul class="divide-y divide-garis">
        @forelse ($daftar as $d)
            <li><a class="flex flex-wrap items-start justify-between gap-3 px-5 py-4 hover:bg-kanvas" href="{{ route('masuk.show', $d->surat) }}">
                <span class="min-w-0 text-sm"><b class="block text-[15px]">{{ $d->surat->perihal }}</b>{{ $d->instruksi }}<span class="block text-redup">Dari {{ $d->dari->name }}, surat {{ $d->surat->asal }}@if ($d->batas_waktu). Batas {{ $d->batas_waktu->translatedFormat('j F Y') }}@endif</span></span><x-status :nilai="$d->status"/></a></li>
        @empty
            <li class="px-5 py-10 text-center text-redup">{{ $selesai ? 'Belum ada disposisi yang selesai.' : 'Tidak ada disposisi yang perlu ditindaklanjuti.' }}</li>
        @endforelse
    </ul>
    {{ $daftar->links() }}
</div>
@endsection
