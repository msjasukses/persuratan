@extends('layouts.aplikasi')
@section('judul', 'Beranda')
@section('keterangan', now()->translatedFormat('l, j F Y'))
@section('aksi')
    @can('kelola')<a class="btn" href="{{ route('masuk.create') }}">Catat surat masuk</a><a class="btn btn-utama" href="{{ route('keluar.create') }}">Buat surat</a>@endcan
@endsection
@section('konten')
<dl class="panel grid grid-cols-2 divide-garis max-lg:[&>*:nth-child(even)]:border-l max-lg:[&>*:nth-child(n+3)]:border-t lg:grid-cols-4 lg:divide-x">
    @foreach (['Surat masuk bulan ini' => $angka['masuk'], 'Surat keluar bulan ini' => $angka['keluar'], 'Menunggu persetujuan' => $angka['menunggu'], 'Disposisi berjalan' => $angka['disposisi']] as $k => $v)
        <div class="border-garis px-5 py-4"><dt class="text-sm text-redup">{{ $k }}</dt><dd class="angka text-3xl font-bold tracking-tight">{{ $v }}</dd></div>
    @endforeach
</dl>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    @include('partials.antrean', ['judul' => 'Surat masuk belum didisposisi', 'kosong' => 'Semua surat masuk sudah ditangani.', 'semua' => route('masuk.index', ['status' => 'baru']),
        'isi' => $belumDisposisi->map(fn ($s) => [route('masuk.show', $s), $s->perihal, $s->asal, $s->tanggal_terima])])
    @include('partials.antrean', ['judul' => auth()->user()->can('setujui') ? 'Perlu persetujuan Anda' : 'Surat keluar dalam proses', 'kosong' => 'Tidak ada surat yang menunggu.', 'semua' => route('keluar.index'),
        'isi' => $menunggu->map(fn ($s) => [route('keluar.show', $s), $s->perihal, $s->tujuan.($s->status === 'revisi' ? ' (perlu revisi)' : ''), $s->updated_at])])
    @if ($permohonan->isNotEmpty())
        @include('partials.antrean', ['judul' => 'Permohonan baru', 'kosong' => '', 'semua' => route('permohonan.index'),
            'isi' => $permohonan->map(fn ($p) => [route('permohonan.index'), $p->template->nama, $p->pemohon->name, $p->created_at])])
    @endif
    @php($maks = max(4, (int) ceil(max($grafik->max('masuk'), $grafik->max('keluar')) / 4) * 4))
    <section class="panel lg:col-span-2">
        <div class="panel-kepala"><h2>Surat per bulan</h2>
            <div class="flex gap-4 text-sm text-redup"><span class="flex items-center gap-1.5"><i class="size-3 rounded-sm bg-masuk"></i>Masuk</span><span class="flex items-center gap-1.5"><i class="size-3 rounded-sm bg-keluar"></i>Keluar</span></div></div>
        <div class="panel-isi">
            <div class="flex gap-3">
                <div class="angka flex h-48 flex-col justify-between text-right text-xs text-redup" aria-hidden="true">@foreach ([4, 3, 2, 1, 0] as $i)<span class="-my-2">{{ $maks / 4 * $i }}</span>@endforeach</div>
                <div class="relative flex-1">
                    <div class="absolute inset-x-0 top-0 flex h-48 flex-col justify-between" aria-hidden="true">@foreach (range(0, 4) as $i)<i class="h-px bg-garis"></i>@endforeach</div>
                    <div class="relative grid grid-cols-12" aria-hidden="true">
                        @foreach ($grafik as $g)
                            <div class="group relative text-center">
                                <div class="flex h-48 items-end justify-center gap-0.5 group-hover:bg-utama/5">
                                    <i class="w-2/5 max-w-5 rounded-t bg-masuk" style="height: {{ $g['masuk'] / $maks * 100 }}%"></i>
                                    <i class="w-2/5 max-w-5 rounded-t bg-keluar" style="height: {{ $g['keluar'] / $maks * 100 }}%"></i>
                                </div>
                                <span class="text-xs text-redup"><span class="max-sm:hidden">{{ $g['bulan'] }}</span><span class="sm:hidden">{{ mb_substr($g['bulan'], 0, 1) }}</span></span>
                                <div @class(['pointer-events-none absolute top-2 z-10 hidden rounded-md bg-tinta px-3 py-2 text-left text-xs whitespace-nowrap text-white group-hover:block', 'left-0' => $loop->index < 6, 'right-0' => $loop->index >= 6])><b>{{ $g['lengkap'] }}</b><br>Masuk {{ $g['masuk'] }}<br>Keluar {{ $g['keluar'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <details class="mt-4 text-sm"><summary class="tautan">Lihat sebagai tabel</summary>
                <table class="tabel mt-2 max-w-md"><thead><tr><th>Bulan</th><th>Masuk</th><th>Keluar</th></tr></thead><tbody>@foreach ($grafik as $g)<tr class="angka"><td>{{ $g['lengkap'] }}</td><td>{{ $g['masuk'] }}</td><td>{{ $g['keluar'] }}</td></tr>@endforeach</tbody></table></details>
        </div>
    </section>
</div>
@endsection
