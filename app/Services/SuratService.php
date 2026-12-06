<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\Permohonan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as Dokumen;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SuratService
{
    private const ROMAWI = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public function __construct(private DatacenterService $datacenter) {}

    /** @param  array<string, mixed>  $data */
    public function catatMasuk(array $data, User $oleh): SuratMasuk
    {
        return DB::transaction(function () use ($data, $oleh) {
            $tahun = Carbon::parse($data['tanggal_terima'])->year;
            $surat = SuratMasuk::create($data + [
                'tahun' => $tahun,
                'nomor_agenda' => $this->nomorBerikut('masuk', $tahun),
                'dibuat_oleh' => $oleh->id,
            ]);
            $surat->catat('Surat dicatat');

            return $surat;
        });
    }

    /** Beri nomor, tanda pengesahan, dan bekukan isi surat. */
    public function setujui(SuratKeluar $surat, User $oleh): void
    {
        DB::transaction(function () use ($surat, $oleh) {
            $surat = SuratKeluar::lockForUpdate()->findOrFail($surat->id);
            $this->pastikan($surat->status === 'diajukan', 'Surat ini tidak sedang menunggu persetujuan.');

            $tahun = $surat->tanggal_surat->year;
            $urut = $this->nomorBerikut('keluar', $tahun);

            $surat->forceFill([
                'tahun' => $tahun,
                'nomor_urut' => $urut,
                'nomor_surat' => $this->formatNomor($urut, $surat->klasifikasi->kode, $surat->tanggal_surat),
                'status' => 'disetujui',
                'catatan' => null,
                'kode_verifikasi' => Str::random(24),
                'cap' => $this->cap($oleh),
                'disetujui_oleh' => $oleh->id,
                'disetujui_pada' => now(),
            ])->save();
            $surat->permohonan?->update(['status' => 'selesai', 'catatan' => null]);
            $surat->catat('Surat disetujui', $surat->nomor_surat);
        });
    }

    /** Surat bernomor tidak dihapus; nomornya tetap terpakai di buku agenda. */
    public function batalkan(SuratKeluar $surat, string $alasan): void
    {
        DB::transaction(function () use ($surat, $alasan) {
            $surat = SuratKeluar::lockForUpdate()->findOrFail($surat->id);
            $this->pastikan($surat->status === 'disetujui', 'Hanya surat yang sudah disetujui yang dapat dibatalkan.');

            $surat->update(['status' => 'batal', 'catatan' => $alasan]);
            $surat->permohonan?->update(['status' => 'baru', 'catatan' => 'Surat sebelumnya dibatalkan dan akan diproses ulang.']);
            $surat->catat('Surat dibatalkan', $alasan);
        });
    }

    /** @param  array<string, mixed>  $data */
    public function buatKeluar(array $data, User $oleh): SuratKeluar
    {
        return DB::transaction(function () use ($data, $oleh) {
            if ($data['permohonan_id'] ?? null) {
                $permohonan = Permohonan::lockForUpdate()->findOrFail($data['permohonan_id']);
                $this->pastikan($permohonan->status === 'baru', 'Permohonan ini sudah diproses.');
                $permohonan->update(['status' => 'diproses', 'catatan' => null]);
            }

            $surat = SuratKeluar::create($data + ['dibuat_oleh' => $oleh->id]);
            $surat->catat('Surat dibuat');

            return $surat;
        });
    }

    public function formatNomor(int $urut, string $klasifikasi, Carbon $tanggal): string
    {
        return strtr(Pengaturan::ambil('format_nomor'), [
            '{nomor}' => str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
            '{klasifikasi}' => $klasifikasi,
            '{sekolah}' => Pengaturan::ambil('kode_sekolah'),
            '{bulan}' => self::ROMAWI[$tanggal->month],
            '{tahun}' => $tanggal->year,
        ]);
    }

    /**
     * Identitas kop & penanda tangan.
     *
     * @return array<string, mixed>
     */
    public function cap(?User $penandaTangan = null): array
    {
        $s = $this->datacenter->sekolah();
        $alamat = implode(', ', array_filter([$s['alamat'] ?? null, $s['kelurahan'] ?? null, $s['kecamatan'] ?? null, $s['kabupaten'] ?? null]));
        $kontak = implode(' | ', array_filter([
            ($s['telepon'] ?? null) ? 'Telp. '.$s['telepon'] : null, $s['email'] ?? null, $s['website'] ?? null,
        ]));

        return [
            'instansi' => Pengaturan::ambil('kop_instansi'),
            'sekolah' => $s['nama_sekolah'] ?? config('app.name'),
            'npsn' => $s['npsn'] ?? null,
            'alamat' => $alamat,
            'kontak' => $kontak,
            'kota' => Pengaturan::ambil('kota_surat') ?: ($s['kabupaten'] ?? ''),
            'nama' => ($s['kepala_sekolah'] ?? null) ?: $penandaTangan?->name,
            'nip' => ($s['nip_kepala_sekolah'] ?? null) ?: ($penandaTangan?->dc_tipe === 'guru' ? $penandaTangan->username : null),
            'ttd' => Pengaturan::ambil('tampilkan_ttd') === '1' ? ($s['ttd_kepala_sekolah'] ?? null) : null,
        ];
    }

    public function pdf(SuratKeluar $surat): Dokumen
    {
        $cap = $surat->cap ?? $this->cap();

        return Pdf::loadView('pdf.surat', [
            'surat' => $surat,
            'cap' => $cap,
            'logo' => $this->logo(),
            'ttd' => $surat->status === 'disetujui' ? $this->datacenter->gambar($cap['ttd'] ?? null) : null,
            'qr' => $surat->kode_verifikasi
                ? 'data:image/png;base64,'.base64_encode((new Writer(new GDLibRenderer(240, 1)))->writeString(route('verifikasi', $surat->kode_verifikasi)))
                : null,
        ])->setPaper('a4');
    }

    public function logo(): ?string
    {
        $unggahan = Pengaturan::ambil('logo');
        if ($unggahan && Storage::disk('local')->exists($unggahan)) {
            return 'data:'.Storage::disk('local')->mimeType($unggahan).';base64,'.base64_encode(Storage::disk('local')->get($unggahan));
        }

        return $this->datacenter->gambar($this->datacenter->sekolah()['logo'] ?? null);
    }

    /** Harus dipanggil di dalam transaksi. */
    private function nomorBerikut(string $jenis, int $tahun): int
    {
        $kunci = compact('jenis', 'tahun');
        DB::table('nomor_urut')->insertOrIgnore($kunci + ['terakhir' => 0]);
        $nomor = DB::table('nomor_urut')->where($kunci)->lockForUpdate()->value('terakhir') + 1;
        DB::table('nomor_urut')->where($kunci)->update(['terakhir' => $nomor]);

        return $nomor;
    }

    private function pastikan(bool $syarat, string $pesan): void
    {
        if (! $syarat) {
            throw ValidationException::withMessages(['status' => $pesan]);
        }
    }
}
