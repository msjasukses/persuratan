<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Data Center ditiru di SQLite memori; data sekolah asli tidak disentuh. */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->buatDatacenter();
        $this->seed(DatabaseSeeder::class);
    }

    protected function pengguna(string $peran, array $lain = []): User
    {
        static $n = 0;
        $n++;

        return User::create($lain + ['name' => "Uji {$peran} {$n}", 'username' => "uji{$n}", 'password' => 'sandi-uji', 'peran' => $peran]);
    }

    private function buatDatacenter(): void
    {
        $skema = Schema::connection('datacenter');
        $akun = function (Blueprint $t) {
            $t->string('password')->nullable();
            $t->boolean('is_aktif')->default(true);
            $t->string('account_status')->default('active');
            $t->timestamp('locked_until')->nullable();
            $t->date('tanggal_lahir')->nullable();
            $t->string('tempat_lahir')->nullable();
            $t->string('alamat')->nullable();
        };
        $skema->create('guru', function (Blueprint $t) use ($akun) {
            $t->id();
            $t->string('nip');
            $t->string('nama_ptk');
            $t->string('jabatan')->nullable();
            $akun($t);
        });
        $skema->create('siswa', function (Blueprint $t) use ($akun) {
            $t->id();
            $t->string('nisn');
            $t->string('nis')->nullable();
            $t->string('nama_siswa');
            $akun($t);
        });
        $skema->create('tahun_ajaran', function (Blueprint $t) {
            $t->id();
            $t->string('nama_tahun_ajaran');
            $t->boolean('is_aktif');
        });
        $skema->create('rombongan_belajar', function (Blueprint $t) {
            $t->id();
            $t->string('nama_rombel');
        });
        $skema->create('siswa_rombel', function (Blueprint $t) {
            $t->id();
            $t->integer('siswa_id');
            $t->integer('rombongan_belajar_id');
            $t->integer('tahun_ajaran_id');
        });
        $skema->create('sekolah', function (Blueprint $t) {
            $t->id();
            $t->string('nama_sekolah');
            $t->string('kabupaten');
            $t->string('kepala_sekolah');
            $t->string('nip_kepala_sekolah');
        });

        $dc = DB::connection('datacenter');
        $dc->table('guru')->insert([
            ['id' => 1, 'nip' => '1001', 'nama_ptk' => 'Guru Satu', 'jabatan' => 'Guru', 'password' => bcrypt('rahasia1')],
            ['id' => 2, 'nip' => '1002', 'nama_ptk' => 'Kepala Dua', 'jabatan' => 'Kepala Sekolah', 'password' => bcrypt('rahasia2')],
        ]);
        $dc->table('siswa')->insert(['id' => 7, 'nisn' => '2001', 'nis' => '55', 'nama_siswa' => "Siti O'Neil <b>", 'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '2012-05-03', 'alamat' => 'Jl. Mawar 1', 'password' => bcrypt('rahasia3')]);
        $dc->table('tahun_ajaran')->insert([['id' => 1, 'nama_tahun_ajaran' => '2025/2026', 'is_aktif' => 0], ['id' => 2, 'nama_tahun_ajaran' => '2026/2027', 'is_aktif' => 1]]);
        $dc->table('rombongan_belajar')->insert([['id' => 1, 'nama_rombel' => 'VII A'], ['id' => 2, 'nama_rombel' => 'VIII A']]);
        $dc->table('siswa_rombel')->insert([['siswa_id' => 7, 'rombongan_belajar_id' => 1, 'tahun_ajaran_id' => 1], ['siswa_id' => 7, 'rombongan_belajar_id' => 2, 'tahun_ajaran_id' => 2]]);
        $dc->table('sekolah')->insert(['nama_sekolah' => 'SMP Uji', 'kabupaten' => 'Bogor', 'kepala_sekolah' => 'Kepala Dua', 'nip_kepala_sekolah' => '1002']);
    }
}
