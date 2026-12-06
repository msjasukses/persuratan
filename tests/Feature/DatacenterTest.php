<?php

namespace Tests\Feature;

use App\Models\Datacenter\Guru;
use App\Models\User;
use App\Services\DatacenterService;
use App\Services\PenggunaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class DatacenterTest extends TestCase
{
    public function test_guru_masuk_dengan_akun_datacenter_tanpa_menyalin_sandi(): void
    {
        $this->post('/login', ['username' => '1001', 'password' => 'rahasia1'])->assertRedirect('/');
        $user = User::where('username', '1001')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('guru', $user->peran);
        $this->assertNull($user->password);
    }

    public function test_sandi_salah_akun_nonaktif_dan_terkunci_ditolak(): void
    {
        $this->post('/login', ['username' => '1001', 'password' => 'salah'])->assertSessionHasErrors('username');
        DB::connection('datacenter')->table('guru')->where('id', 1)->update(['is_aktif' => 0]);
        $this->post('/login', ['username' => '1001', 'password' => 'rahasia1'])->assertSessionHasErrors('username');
        DB::connection('datacenter')->table('guru')->where('id', 1)->update(['is_aktif' => 1, 'locked_until' => now()->addHour()]);
        $this->post('/login', ['username' => '1001', 'password' => 'rahasia1'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_sinkron_mengenali_kepala_menjaga_peran_dan_menonaktifkan_yang_hilang(): void
    {
        $layanan = app(PenggunaService::class);
        $this->assertSame(2, $layanan->sinkronGuru());
        $this->assertSame('kepala', User::where('username', '1002')->value('peran'));

        User::where('username', '1001')->update(['peran' => 'tu']);
        DB::connection('datacenter')->table('guru')->where('id', 2)->delete();
        $layanan->sinkronGuru();
        $this->assertSame('tu', User::where('username', '1001')->value('peran'));
        $this->assertFalse(User::where('username', '1002')->sole()->is_aktif);
    }

    public function test_akun_lokal_kepala_ditautkan_saat_muncul_di_datacenter(): void
    {
        $kepala = User::create(['name' => 'Kepala', 'username' => '1002', 'password' => 'sandi-lokal-1', 'peran' => 'kepala']);

        app(PenggunaService::class)->sinkronGuru();

        $kepala->refresh();
        $this->assertSame(['guru', 2, 'kepala'], [$kepala->dc_tipe, (int) $kepala->dc_id, $kepala->peran]);
        $this->assertSame(1, User::where('username', '1002')->count());
    }

    public function test_login_mengingat_perangkat_bila_diminta(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk Persuratan');
        $this->post('/login', ['username' => '1001', 'password' => 'rahasia1', 'ingat' => '1'])->assertRedirect('/');
        $this->assertNotNull(User::where('username', '1001')->value('remember_token'));
    }

    public function test_datacenter_hanya_bisa_dibaca(): void
    {
        $this->expectException(RuntimeException::class);
        Guru::first()->forceFill(['nama_ptk' => 'Diubah'])->save();
    }

    public function test_data_siswa_memakai_kelas_tahun_ajaran_aktif(): void
    {
        $siswa = app(DatacenterService::class)->cari('siswa', 'Siti')[0];
        $this->assertSame('VIII A', $siswa['kelas']);
        $this->assertSame('Bogor, 3 Mei 2012', $siswa['tempat_tanggal_lahir']);
        $this->assertArrayNotHasKey('password', $siswa);
    }

    public function test_mode_api_memberi_bentuk_data_yang_sama(): void
    {
        config(['datacenter.mode' => 'api', 'datacenter.api.url' => 'http://dc.test/api/v1']);
        Http::fake([
            'dc.test/api/v1/auth/verify-guru' => Http::response(['message' => 'Kombinasi username dan password salah.'], 401),
            'dc.test/api/v1/auth/verify-siswa' => Http::response(['data' => ['id' => 9, 'nisn' => '3001', 'nama_siswa' => 'Budi', 'is_aktif' => true,
                'rombel_sekarang' => ['rombel' => ['nama_rombel' => 'IX B']]]]),
        ]);
        $this->post('/login', ['username' => '3001', 'password' => 'x'])->assertRedirect('/');
        $this->assertSame('Kelas IX B', auth()->user()->jabatan);
        $this->assertSame('siswa', auth()->user()->peran);
    }

    public function test_aplikasi_tetap_terbuka_saat_datacenter_mati(): void
    {
        config(['datacenter.mode' => 'api', 'datacenter.api.url' => 'http://dc.test']);
        Http::fake(fn () => Http::response('', 500));
        $this->get('/login')->assertOk();
        $this->post('/login', ['username' => '1001', 'password' => 'rahasia1'])->assertSessionHasErrors('username');
        $this->actingAs($this->pengguna('admin'))->get('/pengaturan')->assertOk()->assertSee('Terputus');
    }
}
