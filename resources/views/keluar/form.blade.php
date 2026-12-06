@extends('layouts.aplikasi')
@section('judul', $surat->exists ? 'Ubah surat keluar' : 'Buat surat keluar')
@section('keterangan', $permohonan ? 'Permohonan '.$permohonan->pemohon->name.': '.$permohonan->template->nama : 'Nomor surat diberikan otomatis setelah disetujui kepala sekolah.')
@section('konten')
@php($awal = [
    'daftarTemplate' => $template, 'template' => $permohonan?->template_surat_id ?? '', 'keperluan' => $permohonan?->keperluan ?? '',
    'dipilih' => $permohonan ? [['id' => $permohonan->pemohon->dc_id, 'nama' => $permohonan->pemohon->name]] : [],
    'otomatis' => $permohonan && ! old('isi'), 'urlSubjek' => route('keluar.subjek'), 'urlSiapkan' => route('keluar.siapkan'),
])
<form method="post" enctype="multipart/form-data" x-ref="formulir" x-data="penyusun(@js($awal))" action="{{ $surat->exists ? route('keluar.update', $surat) : route('keluar.store') }}" class="grid items-start gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
    @csrf @if ($surat->exists) @method('put') @endif
    <input type="hidden" name="permohonan_id" value="{{ old('permohonan_id', $surat->permohonan_id) }}">
    <div class="grid gap-6">
        <section class="panel">
            <div class="panel-kepala"><h2>Isi dari template</h2></div>
            <div class="panel-isi grid gap-4">
                <div><label class="label" for="pilih-template">Template</label>
                    <select id="pilih-template" class="input" x-model="template"><option value="">Tulis sendiri</option>@foreach ($template as $t)<option value="{{ $t->id }}">{{ $t->nama }}</option>@endforeach</select></div>
                <div x-cloak x-show="tipe !== 'umum'" class="relative">
                    <label class="label" for="cari-subjek" x-text="tipe === 'siswa' ? 'Cari siswa' : 'Cari guru/staf'"></label>
                    <input id="cari-subjek" class="input" type="search" autocomplete="off" x-model="kata" @input.debounce.300ms="cari()" @keydown.enter.prevent placeholder="Nama, NISN, atau NIP">
                    <ul x-show="hasil.length" class="panel absolute inset-x-0 z-20 mt-1 max-h-64 overflow-y-auto shadow-lg">
                        <template x-for="o in hasil" :key="o.id"><li><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-kanvas" @click="pilih(o)"><b x-text="o.nama"></b><span class="block text-[13px] text-redup" x-text="[o.username, o.kelas || o.jabatan].filter(Boolean).join(' · ')"></span></button></li></template>
                    </ul>
                    <ul class="mt-2 grid gap-1.5"><template x-for="(o, i) in dipilih" :key="o.id"><li class="flex items-center justify-between gap-2 rounded bg-utama-lembut px-3 py-1.5 text-sm"><span x-text="o.nama"></span><button type="button" class="font-semibold text-utama" @click="dipilih.splice(i, 1)" :aria-label="'Hapus ' + o.nama">Hapus</button></li></template></ul>
                </div>
                <p x-cloak x-show="galat" x-text="galat" class="galat mt-0" role="alert"></p>
                <button type="button" x-cloak x-show="template" class="btn" :disabled="sibuk || (tipe !== 'umum' && !dipilih.length)" @click="terapkan()" x-text="sibuk ? 'Mengisi…' : 'Isi surat'"></button>
            </div>
        </section>
        <section class="panel">
            <div class="panel-kepala"><h2>Keterangan surat</h2></div>
            <div class="panel-isi grid gap-4">
                <x-isian nama="perihal" label="Perihal" :nilai="$surat->perihal" required/>
                <x-isian nama="tujuan" label="Tujuan" :nilai="$surat->tujuan" required/>
                <x-isian nama="klasifikasi_id" label="Klasifikasi" kosong="Pilih klasifikasi" :pilihan="$klasifikasi->mapWithKeys(fn ($k) => [$k->id => $k->kode.' '.$k->nama])" :nilai="$surat->klasifikasi_id" required/>
                <x-isian nama="gaya" label="Bentuk surat" :pilihan="App\Models\TemplateSurat::GAYA" :nilai="$surat->gaya" required/>
                <x-isian nama="tanggal_surat" label="Tanggal surat" tipe="date" :nilai="$surat->tanggal_surat" required/>
                <x-isian nama="sifat" label="Sifat" :pilihan="App\Models\SuratMasuk::SIFAT" :nilai="$surat->sifat" required/>
                <x-isian nama="lampiran" label="Lampiran" :nilai="$surat->lampiran" placeholder="Contoh: 1 berkas"/>
                <x-unggah/>
            </div>
        </section>
    </div>
    <div class="grid gap-4">
        <x-editor :nilai="old('isi') !== null ? app(App\Services\TemplateService::class)->bersihkan(old('isi')) : $surat->isi"/>
        <div class="flex flex-wrap gap-2"><button class="btn btn-utama" name="aksi" value="ajukan">Ajukan persetujuan</button><button class="btn" name="aksi" value="simpan">Simpan draf</button></div>
    </div>
</form>
@endsection
