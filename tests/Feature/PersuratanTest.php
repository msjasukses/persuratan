<?php

namespace Tests\Feature;

use App\Models\Klasifikasi;
use App\Models\Permohonan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TemplateSurat;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersuratanTest extends TestCase
{
    private function dataMasuk(array $lain = []): array
    {
        return $lain + ['nomor_surat' => '12/DP/2026', 'asal' => 'Dinas Pendidikan', 'perihal' => 'Rapat koordinasi',
            'tanggal_surat' => today()->toDateString(), 'tanggal_terima' => today()->toDateString(), 'sifat' => 'penting'];
    }

    private function dataKeluar(array $lain = []): array
    {
        return $lain + ['klasifikasi_id' => Klasifikasi::where('kode', '005')->value('id'), 'gaya' => 'dinas', 'perihal' => 'Undangan', 'tujuan' => 'Wali murid',
            'tanggal_surat' => today()->toDateString(), 'sifat' => 'biasa', 'isi' => '<p>Dengan hormat</p>', 'aksi' => 'ajukan'];
    }

    public function test_surat_masuk_sampai_disposisi_selesai(): void
    {
        Storage::fake('local');
        $tu = $this->pengguna('tu');
        $guru = $this->pengguna('guru');
        $lain = $this->pengguna('guru');

        $this->actingAs($tu)->post('/surat-masuk', $this->dataMasuk(['berkas' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]]))->assertSessionHasNoErrors();
        $this->post('/surat-masuk', $this->dataMasuk());
        $this->assertSame([1, 2], SuratMasuk::pluck('nomor_agenda')->all());
        $surat = SuratMasuk::first();
        $berkas = $surat->berkas()->sole();

        $this->actingAs($this->pengguna('kepala'))->post("/surat-masuk/{$surat->id}/disposisi", ['kepada' => [$guru->id], 'instruksi' => 'Untuk ditindaklanjuti'])->assertSessionHasNoErrors();

        $this->actingAs($lain)->get("/surat-masuk/{$surat->id}")->assertForbidden();
        $this->get("/berkas/{$berkas->id}")->assertForbidden();
        $this->put('/disposisi/'.$surat->disposisi()->value('id'), ['tindak_lanjut' => 'x'])->assertForbidden();

        $this->actingAs($guru)->get('/disposisi')->assertSee('Rapat koordinasi');
        $this->get("/surat-masuk/{$surat->id}")->assertOk()->assertDontSee('Kirim disposisi');
        $this->get("/berkas/{$berkas->id}")->assertOk();
        $this->put('/disposisi/'.$surat->disposisi()->value('id'), ['tindak_lanjut' => 'Sudah hadir'])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $surat->fresh()->status);
    }

    public function test_surat_keluar_diajukan_disetujui_bernomor_dan_terkunci(): void
    {
        $tu = $this->pengguna('tu');
        $kepala = $this->pengguna('kepala');
        $this->actingAs($tu)->post('/surat-keluar', $this->dataKeluar())->assertSessionHasNoErrors();
        $surat = SuratKeluar::sole();

        $this->put("/surat-keluar/{$surat->id}/setujui")->assertForbidden();
        $this->actingAs($kepala)->put("/surat-keluar/{$surat->id}/setujui")->assertSessionHasNoErrors();
        $this->put("/surat-keluar/{$surat->id}/setujui")->assertSessionHasErrors('status');

        $surat->refresh();
        $this->assertMatchesRegularExpression('#^001/005/SEKOLAH/[IVX]+/'.now()->year.'$#', $surat->nomor_surat);
        $this->assertSame('Kepala Dua', $surat->cap['nama']);
        $this->actingAs($tu)->put("/surat-keluar/{$surat->id}", $this->dataKeluar(['perihal' => 'Diubah']))->assertForbidden();
        $this->delete("/surat-keluar/{$surat->id}")->assertForbidden();
        $this->assertStringStartsWith('%PDF', $this->get("/surat-keluar/{$surat->id}/pdf")->assertOk()->getContent());

        auth()->logout();
        $this->get("/verifikasi/{$surat->kode_verifikasi}")->assertOk()->assertSee($surat->nomor_surat);
        $this->get('/verifikasi/palsu')->assertNotFound();
        $this->actingAs($kepala)->put("/surat-keluar/{$surat->id}/batal", ['catatan' => 'Salah tanggal']);
        $this->get("/verifikasi/{$surat->kode_verifikasi}")->assertSee('Surat sudah dibatalkan');
    }

    public function test_isian_kosong_menahan_pengajuan_tetapi_draf_tersimpan(): void
    {
        $this->actingAs($this->pengguna('tu'))->post('/surat-keluar', $this->dataKeluar(['isi' => '<p>Hari {{hari_tanggal}}</p>']))->assertSessionHasErrors('isi');
        $this->assertSame('draf', SuratKeluar::sole()->status);
    }

    public function test_isi_surat_dibersihkan_dari_skrip(): void
    {
        $this->actingAs($this->pengguna('tu'))->post('/surat-keluar', $this->dataKeluar(['isi' => '<p onclick="x()">Halo<script>alert(1)</script><img src=x onerror=y></p>']));
        $this->assertSame('<p>Halo</p>', SuratKeluar::sole()->isi);
    }

    public function test_siswa_mengajukan_dan_mengunduh_surat(): void
    {
        $this->post('/login', ['username' => '2001', 'password' => 'rahasia3']);
        $siswa = auth()->user();
        $template = TemplateSurat::where('nama', 'Surat Keterangan Siswa Aktif')->sole();
        $this->post('/permohonan', ['template_surat_id' => $template->id, 'keperluan' => 'beasiswa'])->assertSessionHasNoErrors();
        $this->post('/permohonan', ['template_surat_id' => $template->id, 'keperluan' => 'lagi'])->assertSessionHasErrors();
        $this->get('/surat-masuk')->assertForbidden();
        $permohonan = Permohonan::sole();

        $this->actingAs($this->pengguna('tu'))->get("/surat-keluar/create?permohonan={$permohonan->id}")->assertOk();
        $hasil = $this->getJson("/surat-keluar/siapkan?template={$template->id}&id[]=7&keperluan=beasiswa")->assertOk()->json();
        $this->assertStringNotContainsString('{{', $hasil['isi']);
        $this->assertStringContainsString('VIII A', $hasil['isi']);
        $this->assertStringContainsString('&lt;b&gt;', $hasil['isi']);

        $this->post('/surat-keluar', $this->dataKeluar(['permohonan_id' => $permohonan->id, 'isi' => $hasil['isi']]));
        $surat = SuratKeluar::sole();
        $this->actingAs($siswa)->get("/surat-keluar/{$surat->id}/pdf")->assertForbidden();
        $this->actingAs($this->pengguna('kepala'))->put("/surat-keluar/{$surat->id}/setujui");
        $this->actingAs($siswa)->get("/surat-keluar/{$surat->id}/pdf")->assertOk();
        $this->assertSame('selesai', $permohonan->fresh()->status);
    }

    public function test_surat_tugas_memuat_semua_guru(): void
    {
        $template = TemplateSurat::where('nama', 'Surat Tugas Guru/Staf')->sole();
        $isi = $this->actingAs($this->pengguna('tu'))->getJson("/surat-keluar/siapkan?template={$template->id}&id[]=1&id[]=2")->json('isi');
        $this->assertStringContainsString('Guru Satu', $isi);
        $this->assertStringContainsString('Kepala Dua', $isi);
        $this->assertStringContainsString('{{hari_tanggal}}', $isi);
    }

    public function test_semua_halaman_terbuka_untuk_admin(): void
    {
        $this->actingAs(User::where('peran', 'admin')->sole());
        $this->post('/surat-masuk', $this->dataMasuk(['asal' => '=HYPERLINK("x")']));
        $this->post('/surat-keluar', $this->dataKeluar(['aksi' => 'simpan']));
        $s = SuratMasuk::sole();
        $k = SuratKeluar::sole();
        foreach (['/', '/surat-masuk', '/surat-masuk/create', "/surat-masuk/{$s->id}", "/surat-masuk/{$s->id}/edit", "/surat-masuk/{$s->id}/lembar-disposisi",
            '/surat-keluar', '/surat-keluar/create', "/surat-keluar/{$k->id}", "/surat-keluar/{$k->id}/edit", "/surat-keluar/{$k->id}/pdf", '/disposisi', '/permohonan',
            '/laporan', '/laporan?unduh=pdf', '/laporan?jenis=keluar', '/template', '/template/create', '/template/1/edit', '/klasifikasi', '/pengguna', '/pengaturan', '/kata-sandi'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->assertStringContainsString("'=HYPERLINK", $this->get('/laporan?unduh=csv')->streamedContent());
        $this->put('/pengaturan', ['kode_sekolah' => 'SMPU', 'format_nomor' => '{nomor}/{tahun}'])->assertSessionHasNoErrors();
    }
}
