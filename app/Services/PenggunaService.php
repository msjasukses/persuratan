<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Menyalin identitas (tanpa password) akun Data Center ke tabel users. */
class PenggunaService
{
    public function __construct(private DatacenterService $datacenter) {}

    /** @param  array<string, mixed>  $data */
    public function dariDatacenter(array $data): User
    {
        // Akun lokal dengan username yang sama (mis. kepala sekolah yang dibuat admin
        // sebelum tercatat di Data Center) ditautkan, bukan digandakan.
        $user = User::where(['dc_tipe' => $data['tipe'], 'dc_id' => $data['id']])->first()
            ?? User::where('username', $data['username'])->whereNull('dc_tipe')->first()
            ?? new User;
        $user->fill(['dc_tipe' => $data['tipe'], 'dc_id' => $data['id']]);

        // Peran hanya ditebak sekali; setelah itu menjadi keputusan administrator.
        if (! $user->exists) {
            $nipKepala = $this->datacenter->sekolah()['nip_kepala_sekolah'] ?? null;
            $user->peran = match (true) {
                $data['tipe'] === 'siswa' => 'siswa',
                $nipKepala && $nipKepala === $data['username'] => 'kepala',
                default => 'guru',
            };
        }

        $user->fill([
            'name' => $data['nama'],
            'username' => $data['username'],
            'jabatan' => $data['tipe'] === 'siswa' ? ($data['kelas'] ? 'Kelas '.$data['kelas'] : 'Siswa') : $data['jabatan'],
            'is_aktif' => $data['is_aktif'],
        ])->save();

        return $user;
    }

    /** @return int jumlah guru yang disinkronkan */
    public function sinkronGuru(): int
    {
        $guru = $this->datacenter->semuaGuru();

        // Jawaban kosong lebih mungkin gangguan daripada sekolah tanpa guru.
        if (! $guru) {
            return 0;
        }

        DB::transaction(function () use ($guru) {
            foreach ($guru as $data) {
                $this->dariDatacenter($data);
            }

            User::where('dc_tipe', 'guru')->whereNotIn('dc_id', array_column($guru, 'id'))->update(['is_aktif' => false]);
        });

        return count($guru);
    }
}
