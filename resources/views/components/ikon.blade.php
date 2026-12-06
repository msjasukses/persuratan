@props(['nama'])
@php($jalur = [
    'beranda' => 'M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z',
    'masuk' => 'M3 13h5l2 3h4l2-3h5M3 13v7h18v-7M12 3v8m-3.5-3.5L12 11l3.5-3.5',
    'keluar' => 'M3 13h5l2 3h4l2-3h5M3 13v7h18v-7M12 11V3M8.5 6.5 12 3l3.5 3.5',
    'disposisi' => 'M5 4v9a3 3 0 0 0 3 3h11m-4-4 4 4-4 4',
    'permohonan' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7m-7 4h5',
    'laporan' => 'M4 5a2 2 0 0 1 2-2h14v18H6a2 2 0 0 1-2-2zm0 12a2 2 0 0 1 2-2h14M9 8h6',
    'template' => 'M4 4h16v5H4zM4 13h7v7H4zm11 0h5v7h-5z',
    'klasifikasi' => 'M3 12V4h8l10 10-8 8zM7.5 8h.01',
    'pengguna' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-7 10a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7M18 14.5a7 7 0 0 1 4 6.5',
    'pengaturan' => 'M4 7h9m4 0h3M4 17h3m4 0h9M15 4.5v5M9 14.5v5',
    'tambah' => 'M12 5v14M5 12h14',
    'menu' => 'M4 7h16M4 12h16M4 17h16',
    'berkas' => 'm20 11-8.5 8.5a5 5 0 0 1-7-7L13 4a3.3 3.3 0 0 1 4.7 4.7L9.500 17a1.600 1.600 0 0 1-2.300-2.300L15 7',
    'cari' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm5-2 5 5',
][$nama])
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $jalur }}"/></svg>
