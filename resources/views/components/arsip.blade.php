@props(['surat'])
<section class="panel">
    <div class="panel-kepala"><h2>Berkas</h2></div>
    <ul class="divide-y divide-garis">
        @forelse ($surat->berkas as $b)
            <li class="flex items-center gap-3 px-5 py-3 text-sm">
                <x-ikon nama="berkas" class="text-redup"/>
                <a class="tautan min-w-0 flex-1 truncate" href="{{ route('berkas.show', $b) }}" target="_blank">{{ $b->nama }}</a>
                <span class="angka text-redup">{{ Number::fileSize($b->ukuran) }}</span>
                @can('kelola')
                    <form method="post" action="{{ route('berkas.destroy', $b) }}" onsubmit="return confirm('Hapus berkas ini secara permanen?')">@csrf @method('delete')
                        <button class="font-semibold text-red-700 hover:underline">Hapus</button></form>
                @endcan
            </li>
        @empty
            <li class="px-5 py-4 text-sm text-redup">Belum ada berkas.</li>
        @endforelse
    </ul>
    {{ $slot }}
</section>
@can('staf')
<section class="panel">
    <div class="panel-kepala"><h2>Riwayat</h2></div>
    <ol class="divide-y divide-garis">
        @foreach ($surat->riwayat as $r)
            <li class="px-5 py-3 text-sm"><p class="font-semibold">{{ $r->aksi }}</p>
                @if ($r->keterangan)<p class="break-words">{{ $r->keterangan }}</p>@endif
                <p class="text-[13px] text-redup">{{ $r->user?->name ?? 'Sistem' }}, {{ $r->created_at->translatedFormat('j M Y H.i') }}</p></li>
        @endforeach
    </ol>
</section>
@endcan
