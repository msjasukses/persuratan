<?php

namespace App\Services;

use App\Models\Datacenter\Guru;
use App\Models\Datacenter\Sekolah;
use App\Models\Datacenter\Siswa;
use App\Models\Datacenter\TahunAjaran;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Satu-satunya pintu ke aplikasi Data Center. Hasil mode "db" dan "api"
 * dinormalkan ke bentuk yang sama, jadi bagian lain tidak perlu membedakannya.
 */
class DatacenterService
{
    public function modeApi(): bool
    {
        return config('datacenter.mode') === 'api';
    }

    /** @return array{terhubung: bool, mode: string, pesan: string, guru?: int, siswa?: int} */
    public function status(): array
    {
        $mode = $this->modeApi() ? 'api' : 'db';

        try {
            if ($this->modeApi()) {
                $jumlah = fn (string $path) => (int) $this->http()->get($path, ['per_page' => 1])->throw()->json('total');

                return ['terhubung' => true, 'mode' => $mode, 'pesan' => 'Terhubung lewat API.',
                    'guru' => $jumlah('/guru'), 'siswa' => $jumlah('/siswa')];
            }

            DB::connection(config('datacenter.connection'))->getPdo();

            return ['terhubung' => true, 'mode' => $mode, 'pesan' => 'Terhubung lewat database.',
                'guru' => Guru::count(), 'siswa' => Siswa::count()];
        } catch (Throwable $e) {
            Log::warning('Data Center tidak dapat dihubungi: '.$e->getMessage());

            return ['terhubung' => false, 'mode' => $mode,
                'pesan' => 'Data Center tidak dapat dihubungi. Periksa pengaturan DATACENTER_* pada berkas .env.'];
        }
    }

    /**
     * Cari siswa atau guru aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public function cari(string $tipe, string $kata, int $batas = 12): array
    {
        if ($this->modeApi()) {
            // API tidak menyaring siswa nonaktif, jadi disaring di sini.
            return collect($this->http()->get("/{$tipe}", ['q' => $kata, 'per_page' => $batas * 2])->throw()->json('data'))
                ->map(fn ($baris) => $this->normalkan($tipe, $baris))
                ->where('is_aktif', true)->take($batas)->values()->all();
        }

        $nama = $tipe === 'siswa' ? 'nama_siswa' : 'nama_ptk';
        $kolom = $tipe === 'siswa' ? [$nama, 'nisn', 'nis'] : [$nama, 'nip'];

        return $this->kueri($tipe)
            ->where('is_aktif', true)
            ->whereAny($kolom, 'like', '%'.addcslashes($kata, '%_\\').'%')
            ->orderBy($nama)->limit($batas)->get()
            ->map(fn ($baris) => $this->normalkan($tipe, $baris->toArray()))->all();
    }

    /** @return array<string, mixed>|null */
    public function temukan(string $tipe, int $id): ?array
    {
        if ($this->modeApi()) {
            $respons = $this->http()->get("/{$tipe}/{$id}");

            return $respons->notFound() ? null : $this->normalkan($tipe, $respons->throw()->json('data'));
        }

        $baris = $this->kueri($tipe)->find($id);

        return $baris ? $this->normalkan($tipe, $baris->toArray()) : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function semuaGuru(): array
    {
        if (! $this->modeApi()) {
            return Guru::orderBy('id')->get()->map(fn ($g) => $this->normalkan('guru', $g->toArray()))->all();
        }

        $hasil = [];
        $halaman = 1;
        do {
            $respons = $this->http()->get('/guru', ['per_page' => 200, 'page' => $halaman])->throw();
            foreach ($respons->json('data') as $baris) {
                $hasil[] = $this->normalkan('guru', $baris);
            }
        } while ($halaman++ < (int) $respons->json('last_page'));

        return $hasil;
    }

    /**
     * Profil sekolah untuk kop surat. Kegagalan tidak di-cache supaya langsung
     * pulih ketika Data Center kembali hidup.
     *
     * @return array<string, mixed>
     */
    public function sekolah(): array
    {
        return $this->ingat('dc.sekolah', fn () => $this->modeApi()
            ? $this->http()->get('/sekolah')->throw()->json('data')
            : Sekolah::first()?->toArray());
    }

    public function tahunAjaran(): ?string
    {
        return $this->ingat('dc.tahun_ajaran', fn () => $this->modeApi()
            ? Arr::first($this->http()->get('/tahun-ajaran', ['aktif' => 1])->throw()->json('data'))
            : TahunAjaran::where('is_aktif', true)->first()?->toArray())['nama_tahun_ajaran'] ?? null;
    }

    /**
     * Verifikasi NIP/NISN. Password tidak pernah disimpan di aplikasi ini.
     *
     * @return array{ok: bool, data?: array<string, mixed>, pesan?: string}
     */
    public function verifikasi(string $username, string $password): array
    {
        $salah = ['ok' => false, 'pesan' => 'Nama pengguna atau kata sandi salah.'];

        foreach (['guru', 'siswa'] as $tipe) {
            if ($this->modeApi()) {
                $respons = $this->http()->post("/auth/verify-{$tipe}", compact('username', 'password'));
                if ($respons->successful()) {
                    return ['ok' => true, 'data' => $this->normalkan($tipe, $respons->json('data'))];
                }
                if (in_array($respons->status(), [403, 423], true)) {
                    return ['ok' => false, 'pesan' => $respons->json('message')];
                }
                if ($respons->status() !== 401 || $respons->json('message') === 'Unauthenticated.') {
                    $respons->throw();
                }

                continue;
            }

            $akun = $this->kueri($tipe)->where($tipe === 'guru' ? 'nip' : 'nisn', $username)->first();
            if (! $akun) {
                continue;
            }
            if (! Hash::isHashed((string) $akun->password) || ! Hash::check($password, $akun->password)) {
                return $salah;
            }
            if (! $akun->is_aktif || strtolower($akun->account_status ?? 'active') !== 'active') {
                return ['ok' => false, 'pesan' => 'Akun Anda tidak aktif di Data Center.'];
            }
            if ($akun->locked_until?->isFuture()) {
                return ['ok' => false, 'pesan' => 'Akun Anda sedang dikunci di Data Center. Coba lagi nanti.'];
            }

            return ['ok' => true, 'data' => $this->normalkan($tipe, $akun->toArray())];
        }

        return $salah;
    }

    /** Gambar dari storage Data Center sebagai data URI untuk PDF. */
    public function gambar(?string $path): ?string
    {
        $akar = config('datacenter.storage_path');
        if (! $path || ! $akar || ! ($akar = realpath($akar))) {
            return null;
        }

        $berkas = realpath($akar.'/'.$path);
        if (! $berkas || ! str_starts_with($berkas, $akar.DIRECTORY_SEPARATOR)) {
            return null;
        }

        $info = @getimagesize($berkas);

        return $info ? 'data:'.$info['mime'].';base64,'.base64_encode(file_get_contents($berkas)) : null;
    }

    private function kueri(string $tipe)
    {
        return $tipe === 'siswa' ? Siswa::with('rombelSekarang.rombel') : Guru::query();
    }

    /** @return array<string, mixed> */
    private function normalkan(string $tipe, array $a): array
    {
        $lahir = ($a['tanggal_lahir'] ?? null)
            ? Carbon::parse($a['tanggal_lahir'])->timezone(config('app.timezone'))->translatedFormat('j F Y')
            : null;

        $data = [
            'tipe' => $tipe,
            'id' => (int) $a['id'],
            'nama' => $a[$tipe === 'siswa' ? 'nama_siswa' : 'nama_ptk'],
            'username' => (string) $a[$tipe === 'siswa' ? 'nisn' : 'nip'],
            'is_aktif' => (bool) ($a['is_aktif'] ?? true),
            'tempat_tanggal_lahir' => implode(', ', array_filter([$a['tempat_lahir'] ?? null, $lahir])),
            'jenis_kelamin' => ['L' => 'Laki-laki', 'P' => 'Perempuan'][$a['jenis_kelamin'] ?? ''] ?? null,
            'agama' => $a['agama'] ?? null,
            'alamat' => $a['alamat'] ?? null,
        ];

        return $data + ($tipe === 'siswa' ? [
            'nisn' => $a['nisn'],
            'nis' => $a['nis'] ?? null,
            'kelas' => Arr::get($a, 'rombel_sekarang.rombel.nama_rombel'),
            'orang_tua' => ($a['nama_ayah'] ?? null) ?: ($a['nama_ibu'] ?? null),
            'jabatan' => null,
        ] : [
            'nip' => $a['nip'],
            'nuptk' => $a['nuptk'] ?? null,
            'jabatan' => $a['jabatan'] ?? 'Guru',
            'status_kepegawaian' => $a['status_kepegawaian'] ?? null,
        ]);
    }

    /** @return array<string, mixed> */
    private function ingat(string $kunci, callable $ambil): array
    {
        if ($tersimpan = Cache::get($kunci)) {
            return $tersimpan;
        }

        try {
            $data = $ambil() ?? [];
        } catch (Throwable $e) {
            Log::warning("Gagal membaca {$kunci} dari Data Center: ".$e->getMessage());

            return [];
        }

        if ($data) {
            Cache::put($kunci, $data, config('datacenter.cache_ttl'));
        }

        return $data;
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('datacenter.api.url'))
            ->timeout(config('datacenter.api.timeout'))
            ->acceptJson()
            ->withToken((string) config('datacenter.api.token'));
    }
}
