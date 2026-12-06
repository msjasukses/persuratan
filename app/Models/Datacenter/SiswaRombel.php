<?php

namespace App\Models\Datacenter;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiswaRombel extends DatacenterModel
{
    protected $table = 'siswa_rombel';

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'rombongan_belajar_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
}
