<?php

namespace App\Models\Datacenter;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Induk model Data Center. Data induk sekolah hanya boleh diubah di aplikasi
 * Data Center, jadi semua operasi tulis dari sini ditolak.
 */
abstract class DatacenterModel extends Model
{
    protected $hidden = ['password', 'remember_token'];

    public function getConnectionName(): string
    {
        return config('datacenter.connection');
    }

    protected static function booted(): void
    {
        $tolak = fn (Model $model) => throw new RuntimeException('Data Center hanya boleh dibaca ('.$model::class.').');

        static::saving($tolak);
        static::deleting($tolak);
    }
}
