<?php

namespace App\Models\Datacenter;

use Illuminate\Database\Eloquent\Relations\HasOne;

class Siswa extends DatacenterModel
{
    protected $table = 'siswa';

    protected function casts(): array
    {
        return ['is_aktif' => 'boolean', 'locked_until' => 'datetime'];
    }

    public function rombelSekarang(): HasOne
    {
        return $this->hasOne(SiswaRombel::class, 'siswa_id')
            ->whereHas('tahunAjaran', fn ($q) => $q->where('is_aktif', true));
    }
}
