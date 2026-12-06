<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class TemplateService
{
    private const POLA = '/\{\{(?:\s|&nbsp;)*([a-z0-9_]+)(?:\s|&nbsp;)*\}\}/i';

    public function __construct(private DatacenterService $datacenter) {}

    /** Isi surat dicetak apa adanya, jadi hanya format teks sederhana yang lolos. */
    public function bersihkan(string $html): string
    {
        $config = (new HtmlSanitizerConfig)->withMaxInputLength(500_000);
        foreach (['p', 'div', 'br', 'b', 'strong', 'i', 'em', 'u', 'ol', 'ul', 'li', 'table', 'thead', 'tbody', 'tr', 'td', 'th'] as $tag) {
            $config = $config->allowElement($tag, ['align', 'colspan', 'width']);
        }
        $config = $config->blockElement('span')->blockElement('font');

        return trim((new HtmlSanitizer($config))->sanitize($html));
    }

    /**
     * Isian yang belum terisi, mis. ["hari_tanggal", "tempat"].
     *
     * @return array<int, string>
     */
    public function isianKosong(string $teks): array
    {
        preg_match_all(self::POLA, $teks, $cocok);

        return array_values(array_unique(array_map('strtolower', $cocok[1])));
    }

    /**
     * Isi penanda {{...}} dengan data sekolah dan subjek. Penanda tanpa data
     * dibiarkan agar petugas melengkapinya di formulir.
     *
     * @param  array<int, array<string, mixed>>  $subjek
     * @param  array<string, string|null>  $tambahan
     */
    public function isi(string $teks, array $subjek, array $tambahan = [], bool $html = true): string
    {
        $sekolah = $this->datacenter->sekolah();
        $data = array_merge($subjek[0] ?? [], [
            'sekolah' => $sekolah['nama_sekolah'] ?? null,
            'npsn' => $sekolah['npsn'] ?? null,
            'alamat_sekolah' => $sekolah['alamat'] ?? null,
            'kepala_sekolah' => $sekolah['kepala_sekolah'] ?? null,
            'nip_kepala_sekolah' => $sekolah['nip_kepala_sekolah'] ?? null,
            'tahun_ajaran' => $this->datacenter->tahunAjaran(),
        ], $tambahan);

        if ($html && $subjek) {
            $teks = preg_replace('/(?:<p[^>]*>)?\{\{\s*daftar\s*\}\}(?:<\/p>)?/i', $this->tabel($subjek), $teks);
        }

        return preg_replace_callback(self::POLA, function ($m) use ($data, $html) {
            $nilai = $data[strtolower($m[1])] ?? null;

            return is_scalar($nilai) && (string) $nilai !== '' ? ($html ? e($nilai) : (string) $nilai) : $m[0];
        }, $teks);
    }

    /** @param  array<int, array<string, mixed>>  $subjek */
    private function tabel(array $subjek): string
    {
        $siswa = $subjek[0]['tipe'] === 'siswa';
        $html = '<table><tbody><tr><th>No</th><th>Nama</th><th>'.($siswa ? 'NISN' : 'NIP').'</th><th>'.($siswa ? 'Kelas' : 'Jabatan').'</th></tr>';
        foreach ($subjek as $i => $s) {
            $html .= '<tr><td>'.($i + 1).'</td><td>'.e($s['nama']).'</td><td>'.e($s['username']).'</td><td>'
                .e($siswa ? $s['kelas'] : $s['jabatan']).'</td></tr>';
        }

        return $html.'</tbody></table>';
    }
}
