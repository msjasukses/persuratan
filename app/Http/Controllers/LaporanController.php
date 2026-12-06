<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\SuratService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Buku agenda surat masuk & keluar: layar, PDF, dan CSV untuk Excel. */
class LaporanController extends Controller
{
    public function __invoke(Request $r, SuratService $layanan)
    {
        $r->validate(['dari' => 'nullable|date', 'sampai' => 'nullable|date|after_or_equal:dari', 'jenis' => 'nullable|in:masuk,keluar']);
        $jenis = $r->input('jenis') ?: 'masuk';
        $dari = $r->date('dari') ?? now()->startOfMonth();
        $sampai = $r->date('sampai') ?? today()->max($dari);
        [$kolom, $baris] = $jenis === 'masuk' ? $this->masuk($dari, $sampai) : $this->keluar($dari, $sampai);
        $data = compact('jenis', 'dari', 'sampai', 'kolom', 'baris');
        $nama = "agenda-surat-{$jenis}-{$dari->format('Ymd')}-{$sampai->format('Ymd')}";

        return match ($r->query('unduh')) {
            'pdf' => Pdf::loadView('pdf.agenda', $data + ['cap' => $layanan->cap(), 'logo' => $layanan->logo()])
                ->setPaper('a4', 'landscape')->stream("{$nama}.pdf"),
            'csv' => response()->streamDownload(function () use ($kolom, $baris) {
                $keluaran = fopen('php://output', 'w');
                fwrite($keluaran, "\xEF\xBB\xBF");
                fputcsv($keluaran, $kolom, ';', '"', '');
                foreach ($baris as $b) {
                    // Awalan rumus dinetralkan supaya tidak dijalankan Excel.
                    fputcsv($keluaran, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $b), ';', '"', '');
                }
                fclose($keluaran);
            }, "{$nama}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']),
            default => view('laporan', $data),
        };
    }

    private function masuk(Carbon $dari, Carbon $sampai): array
    {
        return [['Agenda', 'Diterima', 'Nomor surat', 'Tanggal surat', 'Asal', 'Perihal', 'Sifat', 'Status'],
            SuratMasuk::whereDate('tanggal_terima', '>=', $dari)->whereDate('tanggal_terima', '<=', $sampai)
                ->orderBy('tahun')->orderBy('nomor_agenda')->get()
                ->map(fn ($s) => [$s->nomor_agenda, $s->tanggal_terima->format('d/m/Y'), $s->nomor_surat, $s->tanggal_surat->format('d/m/Y'),
                    $s->asal, $s->perihal, SuratMasuk::SIFAT[$s->sifat], SuratMasuk::STATUS[$s->status]])];
    }

    private function keluar(Carbon $dari, Carbon $sampai): array
    {
        return [['Urut', 'Tanggal', 'Nomor surat', 'Kode', 'Tujuan', 'Perihal', 'Sifat', 'Status'],
            SuratKeluar::with('klasifikasi')->whereNotNull('nomor_surat')
                ->whereDate('tanggal_surat', '>=', $dari)->whereDate('tanggal_surat', '<=', $sampai)
                ->orderBy('tahun')->orderBy('nomor_urut')->get()
                ->map(fn ($s) => [$s->nomor_urut, $s->tanggal_surat->format('d/m/Y'), $s->nomor_surat, $s->klasifikasi->kode,
                    $s->tujuan, $s->perihal, SuratMasuk::SIFAT[$s->sifat], SuratKeluar::STATUS[$s->status]])];
    }
}
