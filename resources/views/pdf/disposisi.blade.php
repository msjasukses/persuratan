<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Lembar disposisi</title><style>
@page { margin: 14mm 18mm } body { font-family: 'Times New Roman', Times, serif; font-size: 11pt } table { width: 100%; border-collapse: collapse } .kop { border-bottom: 3px double #000 } .kop td { padding-bottom: 3mm }
.k td, .k th { border: 1px solid #000; padding: 2mm; vertical-align: top; text-align: left } h1 { font-size: 13pt; text-align: center; margin: 5mm 0 }
</style></head><body>@include('pdf.kop')<h1>LEMBAR DISPOSISI</h1>
<table class="k">
    <tr><td style="width:50%">Surat dari: <b>{{ $surat->asal }}</b><br>Nomor: {{ $surat->nomor_surat }}<br>Tanggal: {{ $surat->tanggal_surat->translatedFormat('j F Y') }}</td><td>Diterima: {{ $surat->tanggal_terima->translatedFormat('j F Y') }}<br>Nomor agenda: <b>{{ $surat->nomor_agenda }}/{{ $surat->tahun }}</b><br>Sifat: {{ App\Models\SuratMasuk::SIFAT[$surat->sifat] }}</td></tr>
    <tr><td colspan="2">Perihal: <b>{{ $surat->perihal }}</b></td></tr></table>
<table class="k" style="margin-top:5mm"><tr><th>Diteruskan kepada</th><th>Instruksi dan catatan</th><th>Tindak lanjut</th></tr>
    @forelse ($surat->disposisi as $d)<tr><td>{{ $d->kepada->name }}</td><td>{{ $d->instruksi }} {{ $d->batas_waktu ? '(batas '.$d->batas_waktu->format('d/m/Y').')' : '' }}<br>{{ $d->catatan }}</td><td>{{ $d->tindak_lanjut }}</td></tr>
    @empty<tr><td style="height:70mm"></td><td></td><td></td></tr>@endforelse</table>
<table style="margin-top:10mm;page-break-inside:avoid"><tr><td></td><td style="width:70mm">Kepala Sekolah,<br><br><br><br><b>{{ $cap['nama'] }}</b>@if ($cap['nip'])<br>NIP {{ $cap['nip'] }}@endif</td></tr></table></body></html>
