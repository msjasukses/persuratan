@extends('layouts.aplikasi')
@section('judul', $template->exists ? 'Ubah template' : 'Tambah template')
@section('aksi')@if ($template->exists)<form method="post" action="{{ route('template.destroy', $template) }}" onsubmit="return confirm('Hapus template ini?')">@csrf @method('delete')<button class="btn btn-bahaya">Hapus</button></form>@endif @endsection
@section('konten')
@php($penanda = [
    'Siswa' => ['nama', 'nis', 'nisn', 'kelas', 'orang_tua', 'tempat_tanggal_lahir', 'jenis_kelamin', 'agama', 'alamat'],
    'Guru/staf' => ['nama', 'nip', 'nuptk', 'jabatan', 'status_kepegawaian'],
    'Sekolah' => ['sekolah', 'npsn', 'alamat_sekolah', 'kepala_sekolah', 'nip_kepala_sekolah', 'tahun_ajaran'],
    'Lainnya' => ['keperluan', 'daftar', 'hari_tanggal', 'waktu', 'tempat'],
])
<form method="post" action="{{ $template->exists ? route('template.update', $template) : route('template.store') }}" class="grid items-start gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
    @csrf @if ($template->exists) @method('put') @endif
    <div class="panel panel-isi grid gap-4">
        <x-isian nama="nama" label="Nama template" :nilai="$template->nama" required/>
        <x-isian nama="perihal" label="Perihal / judul surat" :nilai="$template->perihal" required/>
        <x-isian nama="subjek" label="Diisi dengan data" :pilihan="App\Models\TemplateSurat::SUBJEK" :nilai="$template->subjek" required/>
        <x-isian nama="gaya" label="Bentuk surat" :pilihan="App\Models\TemplateSurat::GAYA" :nilai="$template->gaya" required/>
        <x-isian nama="klasifikasi_id" label="Klasifikasi" kosong="Pilih klasifikasi" :pilihan="$klasifikasi->mapWithKeys(fn ($k) => [$k->id => $k->kode.' '.$k->nama])" :nilai="$template->klasifikasi_id" required/>
        <label class="flex gap-2.5 text-sm"><input type="checkbox" class="accent-utama" name="bisa_diajukan" value="1" @checked($errors->any() ? old('bisa_diajukan') : $template->bisa_diajukan)>Dapat diajukan sendiri oleh siswa/guru</label>
        <label class="flex gap-2.5 text-sm"><input type="checkbox" class="accent-utama" name="is_aktif" value="1" @checked($errors->any() ? old('is_aktif') : $template->is_aktif)>Aktif</label>
        <button class="btn btn-utama">Simpan template</button>
    </div>
    <div>
        <x-editor :nilai="old('isi') !== null ? app(App\Services\TemplateService::class)->bersihkan(old('isi')) : $template->isi" :penanda="$penanda"/>
        <p class="bantuan mt-3">Kata di dalam kurung kurawal ganda diganti dengan data saat surat dibuat. Anda boleh membuat penanda sendiri, misalnya @{{nama_lomba}}; petugas akan diminta mengisinya. Penanda "daftar" menjadi tabel semua orang yang dipilih.</p>
    </div>
</form>
@endsection
