@extends('layouts.aplikasi')
@section('judul', 'Surat masuk')
@section('aksi')@can('kelola')<a class="btn btn-utama" href="{{ route('masuk.create') }}"><x-ikon nama="tambah"/>Catat surat</a>@endcan @endsection
@section('konten')
<div class="panel">
    <form class="flex flex-wrap gap-2 border-b border-garis p-4">
        <input class="input min-w-52 flex-1" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor, asal, atau perihal" aria-label="Cari surat">
        <select class="input w-auto" name="status" aria-label="Status" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (App\Models\SuratMasuk::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <select class="input w-auto" name="sifat" aria-label="Sifat" onchange="this.form.submit()"><option value="">Semua sifat</option>@foreach (App\Models\SuratMasuk::SIFAT as $k => $v)<option value="{{ $k }}" @selected(request('sifat') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn">Cari</button>
    </form>
    <div class="overflow-x-auto"><table class="tabel">
        <thead><tr><th>Agenda</th><th>Surat</th><th>Asal</th><th>Diterima</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($daftar as $s)
            <tr><td class="angka font-bold text-cap">{{ str_pad($s->nomor_agenda, 3, '0', STR_PAD_LEFT) }}</td>
                <td class="min-w-60"><a class="font-semibold hover:underline" href="{{ route('masuk.show', $s) }}">{{ $s->perihal }}</a>
                    <div class="text-[13px] text-redup">{{ $s->nomor_surat }}@if ($s->berkas_count) · {{ $s->berkas_count }} berkas @endif</div></td>
                <td class="min-w-40">{{ $s->asal }}</td><td class="angka whitespace-nowrap">{{ $s->tanggal_terima->translatedFormat('j M Y') }}</td>
                <td><div class="flex flex-wrap gap-1"><x-status :nilai="$s->status" :label="App\Models\SuratMasuk::STATUS[$s->status]"/>@if ($s->sifat !== 'biasa')<x-status :nilai="$s->sifat"/>@endif</div></td></tr>
        @empty
            <tr><td colspan="5" class="py-10! text-center text-redup">{{ request()->anyFilled('q', 'status', 'sifat') ? 'Tidak ada surat yang cocok dengan pencarian.' : 'Belum ada surat masuk. Catat surat pertama untuk memulai buku agenda.' }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $daftar->links() }}
</div>
@endsection
