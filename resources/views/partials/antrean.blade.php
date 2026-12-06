<section class="panel">
    <div class="panel-kepala"><h2>{{ $judul }}</h2>@if ($isi->isNotEmpty())<a class="tautan text-sm" href="{{ $semua }}">Lihat semua</a>@endif</div>
    <ul class="divide-y divide-garis">
        @forelse ($isi as [$url, $utama, $kecil, $waktu])
            <li><a href="{{ $url }}" class="flex items-baseline gap-4 px-5 py-3 text-sm hover:bg-kanvas"><span class="min-w-0 flex-1"><b class="block truncate font-semibold">{{ $utama }}</b><span class="block truncate text-redup">{{ $kecil }}</span></span>
                <span class="text-[13px] whitespace-nowrap text-redup">{{ $waktu->translatedFormat('j M') }}</span></a></li>
        @empty
            <li class="px-5 py-6 text-sm text-redup">{{ $kosong }}</li>
        @endforelse
    </ul>
</section>
