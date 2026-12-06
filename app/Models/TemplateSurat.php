<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateSurat extends Model
{
    public const SUBJEK = ['umum' => 'Umum', 'siswa' => 'Siswa', 'guru' => 'Guru/Staf'];

    public const GAYA = ['keterangan' => 'Surat keterangan / tugas (berjudul di tengah)', 'dinas' => 'Surat dinas (Nomor, Hal, Yth.)'];

    protected $table = 'template_surat';

    protected $fillable = ['nama', 'klasifikasi_id', 'subjek', 'gaya', 'perihal', 'isi', 'bisa_diajukan', 'is_aktif'];

    protected function casts(): array
    {
        return ['bisa_diajukan' => 'boolean', 'is_aktif' => 'boolean'];
    }

    public function klasifikasi(): BelongsTo
    {
        return $this->belongsTo(Klasifikasi::class);
    }

    /** Template yang boleh diajukan sendiri oleh pengguna ini. */
    public function scopeUntukPemohon(Builder $q, User $user): Builder
    {
        return $q->where('is_aktif', true)->where('bisa_diajukan', true)->where('subjek', $user->dc_tipe);
    }
}
