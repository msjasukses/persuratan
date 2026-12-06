<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Permohonan extends Model
{
    public const STATUS = ['baru' => 'Menunggu diproses', 'diproses' => 'Sedang diproses', 'selesai' => 'Surat terbit', 'ditolak' => 'Ditolak'];

    protected $table = 'permohonan';

    protected $fillable = ['pemohon_id', 'template_surat_id', 'keperluan', 'status', 'catatan'];

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TemplateSurat::class, 'template_surat_id');
    }

    public function surat(): HasOne
    {
        return $this->hasOne(SuratKeluar::class)->latestOfMany();
    }
}
