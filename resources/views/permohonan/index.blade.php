@extends('layouts.aplikasi')
@section('judul', 'Permohonan surat')
@section('keterangan', auth()->user()->can('staf') ? 'Permintaan surat dari siswa dan guru.' : 'Ajukan surat dan unduh hasilnya setelah disetujui.')
@section('konten')
@can('mohon')
<form method="post" class="panel panel-isi mb-6 grid gap-5 sm:grid-cols-2">@csrf
    <x-isian nama="template_surat_id" label="Jenis surat" kosong="Pilih jenis surat" :pilihan="$template->pluck('nama', 'id')" required/>
    <x-isian nama="keperluan" label="Keperluan" required maxlength="500" placeholder="Contoh: pendaftaran beasiswa"/>
    <div><button class="btn btn-utama">Ajukan permohonan</button></div>
</form>
@endcan
<div class="panel"><ul class="divide-y divide-garis">
    @forelse ($daftar as $p)
        <li class="flex flex-wrap items-start justify-between gap-4 px-5 py-4 text-sm">
            <div class="min-w-0 flex-1 basis-72"><b class="text-[15px]">{{ $p->template->nama }}</b>
                @can('staf')<p>{{ $p->pemohon->name }} <span class="text-redup">{{ $p->pemohon->jabatan }}</span></p>@endcan
                <p class="break-words text-redup">Untuk {{ $p->keperluan }}, diajukan {{ $p->created_at->translatedFormat('j F Y') }}</p>
                @if ($p->catatan)<p class="mt-1">Catatan: {{ $p->catatan }}</p>@endif</div>
            <div class="flex flex-wrap items-center gap-2"><x-status :nilai="$p->status" :label="App\Models\Permohonan::STATUS[$p->status]"/>
                @if ($p->status === 'selesai' && $p->surat)<a class="btn" target="_blank" href="{{ route('keluar.pdf', $p->surat) }}">Unduh surat</a>@endif
                @if ($p->status === 'diproses' && $p->surat)@can('staf')<a class="btn" href="{{ route('keluar.show', $p->surat) }}">Lihat surat</a>@endcan @endif
                @if ($p->status === 'baru')@can('kelola')
                    <a class="btn btn-utama" href="{{ route('keluar.create', ['permohonan' => $p->id]) }}">Buat surat</a>
                    <details class="relative"><summary class="btn btn-bahaya list-none">Tolak</summary>
                        <form method="post" action="{{ route('permohonan.tolak', $p) }}" class="panel absolute right-0 z-10 mt-1 grid w-72 gap-2 p-4 shadow-lg">@csrf @method('put')
                            <label class="label mb-0" for="tolak-{{ $p->id }}">Alasan penolakan</label><textarea class="input" id="tolak-{{ $p->id }}" name="catatan" rows="2" required></textarea><button class="btn btn-bahaya">Tolak permohonan</button></form></details>
                @endcan @endif</div>
        </li>
    @empty
        <li class="px-5 py-10 text-center text-redup">Belum ada permohonan surat.</li>
    @endforelse
</ul>{{ $daftar->links() }}</div>
@endsection
