@extends('layouts.aplikasi')
@section('judul', 'Surat keluar')
@section('aksi')@can('kelola')<a class="btn btn-utama" href="{{ route('keluar.create') }}"><x-ikon nama="tambah"/>Buat surat</a>@endcan @endsection
@section('konten')
<div class="panel">
    <form class="flex flex-wrap gap-2 border-b border-garis p-4">
        <input class="input min-w-52 flex-1" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor, tujuan, atau perihal" aria-label="Cari surat">
        <select class="input w-auto" name="status" aria-label="Status" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (App\Models\SuratKeluar::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn">Cari</button>
    </form>
    <div class="overflow-x-auto"><table class="tabel">
        <thead><tr><th>Surat</th><th>Tujuan</th><th>Tanggal</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($daftar as $s)
            <tr><td class="min-w-64"><a class="font-semibold hover:underline" href="{{ route('keluar.show', $s) }}">{{ $s->perihal }}</a><div class="angka text-[13px] text-redup">{{ $s->nomor_surat ?? 'Belum bernomor' }}</div></td>
                <td class="min-w-40">{{ $s->tujuan }}</td><td class="angka whitespace-nowrap">{{ $s->tanggal_surat->translatedFormat('j M Y') }}</td><td><x-status :nilai="$s->status" :label="App\Models\SuratKeluar::STATUS[$s->status]"/></td></tr>
        @empty
            <tr><td colspan="4" class="py-10! text-center text-redup">{{ request()->anyFilled('q', 'status') ? 'Tidak ada surat yang cocok dengan pencarian.' : 'Belum ada surat keluar. Buat surat dari template untuk memulai.' }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $daftar->links() }}
</div>
@endsection
