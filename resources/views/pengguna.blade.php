@extends('layouts.aplikasi')
@section('judul', 'Pengguna')
@section('keterangan', 'Guru dan staf berasal dari Data Center. Di sini Anda mengatur perannya.')
@section('aksi')<form method="post" action="{{ route('pengguna.sinkron') }}">@csrf<button class="btn">Sinkronkan guru</button></form>@endsection
@section('konten')
@php($peran = Arr::except(App\Models\User::PERAN, 'siswa'))
<details class="panel mb-6" @if($errors->hasAny('username', 'name', 'password')) open @endif><summary class="px-5 py-3.5 font-semibold">Tambah akun lokal</summary>
    <form method="post" action="{{ route('pengguna.store') }}" class="panel-isi grid gap-5 border-t border-garis sm:grid-cols-2">@csrf
        <x-isian nama="name" label="Nama" required/><x-isian nama="jabatan" label="Jabatan"/><x-isian nama="username" label="Nama pengguna" required autocomplete="off"/>
        <x-isian nama="password" label="Kata sandi" tipe="password" required minlength="8" autocomplete="new-password"/><x-isian nama="peran" label="Peran" :pilihan="$peran" nilai="tu" required/>
        <div class="sm:col-span-2"><button class="btn btn-utama">Tambah akun</button></div></form></details>
<div class="panel">
    <form class="flex flex-wrap gap-2 border-b border-garis p-4"><input class="input min-w-52 flex-1" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau NIP" aria-label="Cari pengguna">
        <select class="input w-auto" name="peran" aria-label="Peran" onchange="this.form.submit()"><option value="">Semua pegawai</option>@foreach (App\Models\User::PERAN as $k => $v)<option value="{{ $k }}" @selected(request('peran') === $k)>{{ $v }}</option>@endforeach</select><button class="btn">Cari</button></form>
    <div class="overflow-x-auto"><table class="tabel"><thead><tr><th>Nama</th><th>Sumber</th><th>Status</th><th>Peran</th></tr></thead><tbody>
        @forelse ($daftar as $u)
            <tr><td class="min-w-52"><b>{{ $u->name }}</b><div class="text-[13px] text-redup">{{ $u->username }}{{ $u->jabatan ? ' · '.$u->jabatan : '' }}</div></td><td>{{ $u->dc_id ? 'Data Center' : 'Lokal' }}</td><td>{{ $u->is_aktif ? 'Aktif' : 'Nonaktif' }}</td>
                <td>@if ($u->is(auth()->user()) || $u->peran === 'siswa') {{ App\Models\User::PERAN[$u->peran] }} @else
                    <form method="post" action="{{ route('pengguna.update', $u) }}" class="flex flex-wrap items-center gap-2">@csrf @method('put')
                        <select class="input w-auto" name="peran" aria-label="Peran {{ $u->name }}">@foreach ($peran as $k => $v)<option value="{{ $k }}" @selected($u->peran === $k)>{{ $v }}</option>@endforeach</select>
                        @unless ($u->dc_id)<input class="input w-40" type="password" name="password" placeholder="Sandi baru" aria-label="Sandi baru" autocomplete="new-password"><label class="flex gap-1.5"><input type="checkbox" class="accent-utama" name="is_aktif" value="1" @checked($u->is_aktif)>Aktif</label>@endunless
                        <button class="btn">Simpan</button></form> @endif</td></tr>
        @empty<tr><td colspan="4" class="text-redup">Tidak ada pengguna yang cocok.</td></tr>@endforelse
    </tbody></table></div>{{ $daftar->links() }}
</div>
@endsection
