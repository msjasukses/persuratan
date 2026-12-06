@extends('layouts.aplikasi')
@section('judul', 'Pengaturan')
@section('konten')
<div class="grid items-start gap-6 lg:grid-cols-3">
    <form method="post" enctype="multipart/form-data" class="panel panel-isi grid gap-5 lg:col-span-2">@csrf @method('put')
        <x-isian nama="kop_instansi" label="Nama instansi di atas nama sekolah" tipe="textarea" :nilai="$nilai['kop_instansi']" bantuan="Satu baris untuk tiap tingkat, misalnya pemerintah daerah lalu dinas pendidikan."/>
        <div class="grid gap-5 sm:grid-cols-2"><x-isian nama="kode_sekolah" label="Kode sekolah pada nomor surat" :nilai="$nilai['kode_sekolah']" required/><x-isian nama="kota_surat" label="Kota pada tanggal surat" :nilai="$nilai['kota_surat']" bantuan="Kosongkan untuk memakai kabupaten/kota dari Data Center."/></div>
        <x-isian nama="format_nomor" label="Format nomor surat" :nilai="$nilai['format_nomor']" required :bantuan="'Pilihan: {nomor} {klasifikasi} {sekolah} {bulan} {tahun}. Contoh hasil saat ini: '.$contoh"/>
        <div><label class="label" for="logo">Logo kop surat <span class="font-normal text-redup">(opsional)</span></label>@if ($logo)<img src="{{ $logo }}" alt="Logo saat ini" class="mb-2 h-20">@endif
            <input class="input" type="file" id="logo" name="logo" accept=".png,.jpg,.jpeg"><p class="bantuan">Tanpa unggahan, logo diambil dari Data Center.</p>@error('logo')<p class="galat">{{ $message }}</p>@enderror
            @if ($nilai['logo'])<label class="mt-2 flex gap-2.5 text-sm"><input type="checkbox" name="hapus_logo" value="1">Hapus logo unggahan</label>@endif</div>
        <label class="flex gap-2.5 text-sm"><input type="checkbox" class="accent-utama" name="tampilkan_ttd" value="1" @checked($nilai['tampilkan_ttd'] === '1')>Tampilkan gambar tanda tangan kepala sekolah dari Data Center pada surat yang disetujui</label>
        <div><button class="btn btn-utama">Simpan pengaturan</button></div>
    </form>
    <section class="panel"><div class="panel-kepala"><h2>Data Center</h2><x-status :nilai="$status['terhubung'] ? 'selesai' : 'batal'" :label="$status['terhubung'] ? 'Terhubung' : 'Terputus'"/></div>
        <div class="panel-isi text-sm"><p>{{ $status['pesan'] }}</p>
            @if ($status['terhubung'])<dl class="mt-4 grid gap-3">@foreach (['Sekolah' => $profil['nama_sekolah'] ?? 'Belum diisi', 'Kepala sekolah' => $profil['kepala_sekolah'] ?? 'Belum diisi', 'Guru/staf' => $status['guru'], 'Siswa' => $status['siswa']] as $k => $v)<div><dt class="text-redup">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd></div>@endforeach</dl>
            <p class="mt-4 text-redup">Profil sekolah dan kepala sekolah diubah di aplikasi Data Center.</p>@endif</div></section>
</div>
@endsection
