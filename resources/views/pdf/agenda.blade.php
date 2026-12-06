<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Buku agenda</title><style>
@page { margin: 12mm 14mm } body { font-family: 'Times New Roman', Times, serif; font-size: 10pt } table { width: 100%; border-collapse: collapse } .kop { border-bottom: 3px double #000 } .kop td { padding-bottom: 3mm }
.k td, .k th { border: 1px solid #000; padding: 1.2mm 1.5mm; vertical-align: top; text-align: left } h1 { font-size: 13pt; text-align: center; margin: 5mm 0 4mm }
</style></head><body>@include('pdf.kop')<h1>BUKU AGENDA SURAT {{ strtoupper($jenis) }}<br><span style="font-size:10pt;font-weight:normal">{{ $dari->translatedFormat('j F Y') }} sampai {{ $sampai->translatedFormat('j F Y') }}</span></h1>
<table class="k"><thead><tr>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead><tbody>@forelse ($baris as $b)<tr>@foreach ($b as $v)<td>{{ $v }}</td>@endforeach</tr>@empty<tr><td colspan="8">Tidak ada surat.</td></tr>@endforelse</tbody></table></body></html>
