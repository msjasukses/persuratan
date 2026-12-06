<!doctype html><html lang="id"><head><meta charset="utf-8"><title>{{ $surat->perihal }}</title><style>
@page { margin: 14mm 20mm 18mm 25mm } body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.35 }
table { width: 100%; border-collapse: collapse } td { vertical-align: top }
.kop { border-bottom: 3px double #000; margin-bottom: 6mm; line-height: 1.2 } .kop td { vertical-align: middle; padding-bottom: 3mm }
.isi p, .isi div { margin: 0 0 3mm; text-align: justify } .isi table { margin: 0 0 3mm } .isi td { padding: 0.5mm 1mm }
.isi table.daftar td, .isi table.daftar th { border: 1px solid #000; padding: 1mm 2mm; text-align: left }
[align=center] { text-align: center !important } [align=left] { text-align: left !important }
.tanda { position: fixed; top: 105mm; left: 0; right: 0; text-align: center; font-size: 72pt; color: #e3e3e3; transform: rotate(-30deg); z-index: -1 }
</style></head><body>
@if ($surat->status !== 'disetujui')<div class="tanda">{{ $surat->status === 'batal' ? 'DIBATALKAN' : 'DRAF' }}</div>@endif
@include('pdf.kop')
@php($tanggal = trim($cap['kota'].', '.$surat->tanggal_surat->translatedFormat('j F Y'), ', '))
@if ($surat->gaya === 'keterangan')
    <div style="text-align:center;margin-bottom:6mm"><b style="font-size:13pt;text-decoration:underline">{{ mb_strtoupper($surat->perihal) }}</b><br>Nomor: {{ $surat->nomor_surat ?? '........................' }}</div>
@else
    <table style="margin-bottom:6mm"><tr><td><table><tr><td style="width:20mm">Nomor</td><td>: {{ $surat->nomor_surat ?? '........................' }}</td></tr><tr><td>Sifat</td><td>: {{ App\Models\SuratMasuk::SIFAT[$surat->sifat] }}</td></tr><tr><td>Lampiran</td><td>: {{ $surat->lampiran ?: '-' }}</td></tr><tr><td>Hal</td><td>: <b>{{ $surat->perihal }}</b></td></tr></table></td><td style="width:58mm;text-align:right">{{ $tanggal }}</td></tr></table>
    <div style="margin-bottom:6mm">Yth. {{ $surat->tujuan }}<br>di tempat</div>
@endif
<div class="isi">{!! preg_replace('/<table>(?=(?:<tbody>)?<tr><th)/', '<table class="daftar">', $surat->isi) !!}</div>
<table style="margin-top:8mm;page-break-inside:avoid"><tr>
    <td>@if ($qr && $surat->status === 'disetujui')<img src="{{ $qr }}" style="width:24mm"><div style="font-size:8pt;width:55mm">Pindai untuk memeriksa keaslian surat.</div>@endif</td>
    <td style="width:72mm">@if ($surat->gaya === 'keterangan'){{ $tanggal }}<br>@endif Kepala Sekolah,<div style="height:22mm">@if ($ttd)<img src="{{ $ttd }}" style="max-height:22mm;max-width:50mm">@endif</div><b style="text-decoration:underline">{{ $cap['nama'] }}</b>@if ($cap['nip'])<br>NIP {{ $cap['nip'] }}@endif</td></tr></table>
</body></html>
