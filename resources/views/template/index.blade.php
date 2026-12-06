@extends('layouts.aplikasi')
@section('judul', 'Template surat')
@section('keterangan', 'Naskah siap pakai yang terisi otomatis dengan data siswa dan guru.')
@section('aksi')<a class="btn btn-utama" href="{{ route('template.create') }}"><x-ikon nama="tambah"/>Tambah template</a>@endsection
@section('konten')
<div class="panel overflow-x-auto"><table class="tabel"><thead><tr><th>Nama</th><th>Data</th><th>Klasifikasi</th><th>Permohonan</th><th>Status</th></tr></thead><tbody>
    @forelse ($daftar as $t)<tr><td class="min-w-52"><a class="font-semibold hover:underline" href="{{ route('template.edit', $t) }}">{{ $t->nama }}</a></td><td>{{ App\Models\TemplateSurat::SUBJEK[$t->subjek] }}</td><td class="angka">{{ $t->klasifikasi?->kode }}</td><td>{{ $t->bisa_diajukan ? 'Dapat diajukan' : 'Hanya Tata Usaha' }}</td><td>{{ $t->is_aktif ? 'Aktif' : 'Nonaktif' }}</td></tr>
    @empty<tr><td colspan="5" class="text-redup">Belum ada template.</td></tr>@endforelse
</tbody></table></div>
@endsection
