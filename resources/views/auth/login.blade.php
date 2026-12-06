@php($namaSekolah = $sekolah['nama_sekolah'] ?? null)
<!doctype html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>Masuk | {{ config('app.name') }}</title>
    @if($logo)<link rel="icon" href="{{ $logo }}">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Tampilan mengikuti halaman login Data Center agar terasa satu keluarga aplikasi. --}}
<body class="login-latar h-full">
<div class="grid min-h-dvh lg:grid-cols-5">

    <section class="login-hero relative flex flex-col justify-between gap-6 overflow-hidden p-6 lg:min-h-[440px] lg:gap-10 text-white sm:p-12 lg:col-span-3">
        <div aria-hidden="true" class="absolute -top-24 -right-24 size-96 rounded-full bg-white/5 blur-3xl"></div>
        <div aria-hidden="true" class="absolute -bottom-32 -left-12 size-96 rounded-full bg-white/5 blur-3xl"></div>

        <div class="relative flex items-center gap-3">
            @if($logo)
                <img src="{{ $logo }}" alt="" class="size-12 rounded-xl bg-white/95 object-contain p-1.5 shadow-lg">
            @else
                <span class="grid size-12 place-items-center rounded-xl bg-white/20 font-bold ring-2 ring-white/40"><x-ikon nama="keluar" class="size-6"/></span>
            @endif
            <div class="leading-tight">
                <p class="font-bold">Persuratan</p>
                @if($namaSekolah)<p class="text-sm text-white/75">{{ $namaSekolah }}</p>@endif
            </div>
        </div>

        <div class="relative max-w-xl">
            <h1 class="text-2xl leading-tight font-bold text-white sm:text-4xl xl:text-5xl">Selamat datang di Persuratan Sekolah.</h1>
            <p class="mt-4 hidden text-lg leading-relaxed text-white/85 sm:block">Catat surat masuk, susun dan setujui surat keluar, serta ajukan permohonan surat dalam satu tempat yang terhubung dengan Data Center.</p>
        </div>

        <p class="relative hidden text-xs text-white/70 lg:block">© {{ date('Y') }} {{ $namaSekolah ?? config('app.name') }}</p>
    </section>

    <main class="flex items-center justify-center p-6 sm:p-12 lg:col-span-2">
        <div class="w-full max-w-md">
            <h2 class="text-3xl font-bold text-slate-900">Masuk Persuratan</h2>
            <p class="mt-1.5 text-sm text-slate-500">Guru dengan NIP, siswa dengan NISN, memakai kata sandi Data Center.</p>

            <form method="post" class="mt-8 space-y-5">@csrf
                <div>
                    <label for="username" class="mb-1.5 block text-sm font-semibold text-slate-700">NIP, NISN, atau nama pengguna</label>
                    <input id="username" name="username" value="{{ old('username') }}" class="login-input" required autofocus autocomplete="username" placeholder="Masukkan NIP, NISN, atau nama pengguna" @error('username') aria-invalid="true" aria-describedby="username-galat" @enderror>
                    @error('username')<p id="username-galat" class="galat">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Kata sandi</label>
                    <div class="relative" x-data="{ lihat: false }">
                        <input id="password" name="password" :type="lihat ? 'text' : 'password'" type="password" class="login-input pr-11" required autocomplete="current-password" placeholder="••••••••">
                        <button type="button" @click="lihat = !lihat" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" aria-label="Tampilkan kata sandi" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-slate-500 hover:text-slate-700">
                            <svg x-show="!lihat" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.04 12.32a1 1 0 0 1 0-.64C3.42 7.51 7.36 4.5 12 4.5c4.64 0 8.57 3.01 9.96 7.18.07.21.07.43 0 .64-1.39 4.17-5.32 7.18-9.96 7.18-4.64 0-8.57-3.01-9.96-7.18Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="lihat" x-cloak class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.22A10.48 10.48 0 0 0 2.04 12c1.39 4.17 5.32 7.18 9.96 7.18 1.99 0 3.86-.56 5.45-1.52M6.23 6.23A10.45 10.45 0 0 1 12 4.5c4.64 0 8.57 3.01 9.96 7.18a10.52 10.52 0 0 1-4.29 5.54M6.23 6.23 3 3m3.23 3.23 3.65 3.65m7.89 7.89L21 21m-3.23-3.23-3.65-3.65m0 0a3 3 0 1 0-4.24-4.24m4.24 4.24L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="ingat" value="1" class="size-4 rounded border-slate-300 accent-teal-600">
                    Ingat saya di perangkat ini
                </label>

                <button class="login-tombol group">
                    Masuk <span aria-hidden="true" class="transition group-hover:translate-x-1">→</span>
                </button>
            </form>

            <p class="mt-8 text-center text-xs text-slate-500">Lupa kata sandi? Hubungi admin Data Center sekolah.</p>
        </div>
    </main>
</div>
</body>
</html>
