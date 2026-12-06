@props(['nilai', 'label' => null])
@php($warna = match ($nilai) {
    'selesai', 'disetujui' => 'bg-emerald-50 text-emerald-800',
    'baru', 'diajukan', 'penting', 'belum_dibaca' => 'bg-amber-50 text-amber-900',
    'revisi', 'ditolak', 'batal', 'segera', 'rahasia', 'terlambat' => 'bg-red-50 text-red-800',
    'disposisi', 'diproses', 'dibaca' => 'bg-sky-50 text-sky-900',
    default => 'bg-slate-100 text-slate-700',
})
<span {{ $attributes->class(['inline-block rounded px-2 py-0.5 text-[13px] font-semibold whitespace-nowrap', $warna]) }}>{{ $label ?? ['belum_dibaca' => 'Belum dibaca', 'dibaca' => 'Sudah dibaca', 'terlambat' => 'Terlambat', 'selesai' => 'Selesai'][$nilai] ?? ucfirst($nilai) }}</span>
