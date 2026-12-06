<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const PERAN = [
        'admin' => 'Administrator',
        'tu' => 'Tata Usaha',
        'kepala' => 'Kepala Sekolah',
        'guru' => 'Guru/Staf',
        'siswa' => 'Siswa',
    ];

    protected $fillable = ['name', 'username', 'password', 'peran', 'dc_tipe', 'dc_id', 'jabatan', 'is_aktif', 'terakhir_login'];

    protected $attributes = ['is_aktif' => true];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_aktif' => 'boolean', 'terakhir_login' => 'datetime'];
    }

    public function berperan(string ...$peran): bool
    {
        return in_array($this->peran, $peran, true);
    }

    /** Pengelola surat: boleh melihat seluruh arsip. */
    public function adalahStaf(): bool
    {
        return $this->berperan('admin', 'tu', 'kepala');
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(Disposisi::class, 'kepada_id');
    }

    public function scopePegawai(Builder $q): Builder
    {
        return $q->where('is_aktif', true)->where('peran', '!=', 'siswa')->orderBy('name');
    }
}
