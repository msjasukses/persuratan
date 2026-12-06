@extends('layouts.aplikasi')
@section('judul', $surat->perihal)
@section('keterangan', 'Dari '.$surat->asal)
@section('aksi')
    @can('staf')<a class="btn" target="_blank" href="{{ route('disposisi.lembar', $surat) }}">Cetak lembar disposisi</a>@endcan
    @can('kelola')
        @if ($surat->status !== 'selesai')<form method="post" action="{{ route('masuk.selesai', $surat) }}">@csrf @method('put')<button class="btn">Tandai selesai</button></form>@endif
        <a class="btn" href="{{ route('masuk.edit', $surat) }}">Ubah</a>
        <form method="post" action="{{ route('masuk.destroy', $surat) }}" onsubmit="return confirm('Hapus surat ini dari daftar?')">@csrf @method('delete')<button class="btn btn-bahaya">Hapus</button></form>
    @endcan
@endsection
@section('konten')
<div class="grid items-start gap-6 lg:grid-cols-3">
    <div class="grid gap-6 lg:col-span-2">
        <section class="panel panel-isi">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex flex-wrap gap-2"><x-status :nilai="$surat->status" :label="App\Models\SuratMasuk::STATUS[$surat->status]"/><x-status :nilai="$surat->sifat"/></div>
                <div class="cap"><span class="block text-xs font-semibold">Diterima {{ $surat->tanggal_terima->format('d/m/Y') }}</span><b class="angka text-xl leading-tight">{{ str_pad($surat->nomor_agenda, 3, '0', STR_PAD_LEFT) }}/{{ $surat->tahun }}</b></div>
            </div>
            <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                @foreach (['Nomor surat' => $surat->nomor_surat, 'Tanggal surat' => $surat->tanggal_surat->translatedFormat('j F Y'),
                    'Klasifikasi' => $surat->klasifikasi ? $surat->klasifikasi->kode.' '.$surat->klasifikasi->nama : 'Tanpa klasifikasi', 'Asal' => $surat->asal] as $k => $v)
                    <div><dt class="text-redup">{{ $k }}</dt><dd class="font-semibold break-words">{{ $v }}</dd></div>
                @endforeach
            </dl>
            @if ($surat->ringkasan)<p class="mt-5 border-t border-garis pt-4 whitespace-pre-line">{{ $surat->ringkasan }}</p>@endif
        </section>
        <section class="panel">
            <div class="panel-kepala"><h2>Disposisi</h2></div>
            <ul class="divide-y divide-garis">
                @forelse ($surat->disposisi as $d)
                    <li class="px-5 py-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2"><p><b>{{ $d->kepada->name }}</b> <span class="text-redup">dari {{ $d->dari->name }}</span></p><x-status :nilai="$d->status"/></div>
                        <p class="mt-1">{{ $d->instruksi }}@if ($d->batas_waktu), paling lambat {{ $d->batas_waktu->translatedFormat('j F Y') }}@endif</p>
                        @if ($d->catatan)<p class="mt-1 whitespace-pre-line text-redup">{{ $d->catatan }}</p>@endif
                        @if ($d->tindak_lanjut)<p class="mt-3 rounded-md bg-utama-lembut px-3 py-2 whitespace-pre-line"><b>Tindak lanjut:</b> {{ $d->tindak_lanjut }}</p>
                        @elseif ($d->kepada_id === auth()->id())
                            <form method="post" action="{{ route('disposisi.update', $d) }}" class="mt-3 grid gap-2">@csrf @method('put')
                                <label class="label mb-0" for="tl-{{ $d->id }}">Laporan tindak lanjut</label><textarea class="input" id="tl-{{ $d->id }}" name="tindak_lanjut" rows="2" required></textarea>
                                <div><button class="btn btn-utama">Kirim dan selesaikan</button></div></form>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-redup">Surat ini belum didisposisikan.</li>
                @endforelse
            </ul>
        </section>
        @can('staf')
        <form method="post" action="{{ route('disposisi.store', $surat) }}" class="panel" x-data="{ q: '' }">@csrf
            <div class="panel-kepala"><h2>Kirim disposisi</h2></div>
            <div class="panel-isi grid gap-5 sm:grid-cols-2">
                <fieldset class="sm:col-span-2"><legend class="label">Diteruskan kepada</legend>
                    <input class="input mb-2" type="search" x-model="q" placeholder="Saring nama" aria-label="Saring nama">
                    <div class="grid max-h-56 gap-x-4 overflow-y-auto rounded-md border border-garis p-2 sm:grid-cols-2">
                        @foreach ($pegawai as $p)
                            <label class="flex items-start gap-2.5 rounded px-2 py-1.5 text-sm hover:bg-kanvas" x-show="@js(Str::lower($p->name.' '.$p->jabatan)).includes(q.toLowerCase())">
                                <input type="checkbox" class="mt-1 accent-utama" name="kepada[]" value="{{ $p->id }}" @checked(in_array($p->id, old('kepada', [])))><span>{{ $p->name }}<span class="block text-[13px] text-redup">{{ $p->jabatan ?: App\Models\User::PERAN[$p->peran] }}</span></span></label>
                        @endforeach
                    </div>@error('kepada')<p class="galat">{{ $message }}</p>@enderror</fieldset>
                <x-isian nama="instruksi" label="Instruksi" :pilihan="array_combine(App\Models\Disposisi::INSTRUKSI, App\Models\Disposisi::INSTRUKSI)" required/>
                <x-isian nama="batas_waktu" label="Batas waktu" tipe="date" min="{{ today()->format('Y-m-d') }}"/>
                <div class="sm:col-span-2"><x-isian nama="catatan" label="Catatan" tipe="textarea"/></div>
                <div><button class="btn btn-utama">Kirim disposisi</button></div>
            </div>
        </form>
        @endcan
    </div>
    <div class="grid gap-6"><x-arsip :surat="$surat"/></div>
</div>
@endsection
