@php($menu = [
    ['beranda', 'Beranda', 'beranda', 'staf', 0], ['masuk.index', 'Surat masuk', 'masuk', 'staf', $hitung['masuk']],
    ['keluar.index', 'Surat keluar', 'keluar', 'staf', $hitung['keluar']], ['disposisi.index', 'Disposisi saya', 'disposisi', 'pegawai', $hitung['disposisi']],
    ['permohonan.index', 'Permohonan surat', 'permohonan', null, $hitung['permohonan']], ['laporan', 'Buku agenda', 'laporan', 'staf', 0], null,
    ['template.index', 'Template surat', 'template', 'kelola', 0], ['klasifikasi.index', 'Klasifikasi', 'klasifikasi', 'kelola', 0],
    ['pengguna.index', 'Pengguna', 'pengguna', 'admin', 0], ['pengaturan', 'Pengaturan', 'pengaturan', 'admin', 0],
])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ buka: false }" @keydown.escape.window="buka = false">
<a href="#isi" class="sr-only focus:not-sr-only">Langsung ke isi</a>
<div x-cloak x-show="buka" @click="buka = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>
<aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col overflow-y-auto bg-utama-gelap p-4 text-white transition-[translate,visibility] max-lg:invisible max-lg:-translate-x-full" :class="buka && 'max-lg:visible! max-lg:translate-x-0!'">
    <div class="px-3 pt-2 pb-6"><p class="text-lg font-bold tracking-tight">Persuratan</p>
        <p class="text-[13px] leading-snug text-white/70">{{ $sekolah['nama_sekolah'] ?? 'Data Center tidak terhubung' }}</p></div>
    <nav class="flex flex-1 flex-col gap-1" aria-label="Menu utama">
        @foreach ($menu as $m)
            @if (! $m)
                @can('kelola')<hr class="my-3 border-white/15">@endcan
            @elseif (! $m[3] || Gate::allows($m[3]))
                <a class="menu" href="{{ route($m[0]) }}" @if (request()->routeIs(Str::before($m[0], '.').'*')) aria-current="page" @endif>
                    <x-ikon :nama="$m[2]"/><span class="flex-1">{{ $m[1] }}</span>
                    @if ($m[4])<span class="angka rounded bg-white px-1.5 text-[13px] font-bold text-utama-gelap">{{ $m[4] }}</span>@endif
                </a>
            @endif
        @endforeach
    </nav>
    <div class="mt-6 border-t border-white/15 px-3 pt-4 text-sm">
        <p class="font-semibold">{{ auth()->user()->name }}</p>
        <p class="text-[13px] text-white/70">{{ auth()->user()->jabatan ?: App\Models\User::PERAN[auth()->user()->peran] }}</p>
        <div class="mt-3 flex gap-4 text-[13px] font-semibold">
            @if (auth()->user()->password)<a class="hover:underline" href="{{ route('sandi') }}">Kata sandi</a>@endif
            <form method="post" action="{{ route('logout') }}">@csrf<button class="hover:underline">Keluar</button></form>
        </div>
    </div>
</aside>
<div class="lg:pl-64">
    <header class="flex items-center gap-3 border-b border-garis bg-white px-4 py-2 lg:hidden">
        <button class="grid size-10 place-items-center" @click="buka = true" aria-label="Buka menu"><x-ikon nama="menu"/></button><span class="font-bold">Persuratan</span>
    </header>
    <main id="isi" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0"><h1>@yield('judul')</h1>@hasSection('keterangan')<p class="mt-1 text-redup">@yield('keterangan')</p>@endif</div>
            <div class="flex flex-wrap gap-2">@yield('aksi')</div>
        </div>
        @if (session('ok'))<p role="status" class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">{{ session('ok') }}</p>@endif
        @if ($errors->any())<p role="alert" class="mb-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $errors->first() }}</p>@endif
        @yield('konten')
    </main>
</div>
</body>
</html>
