<?php

namespace App\Models;

use App\Models\Concerns\PunyaArsip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratKeluar extends Model
{
    use PunyaArsip, SoftDeletes;

    public const STATUS = ['draf' => 'Draf', 'diajukan' => 'Menunggu persetujuan', 'revisi' => 'Perlu revisi',
        'disetujui' => 'Disetujui', 'batal' => 'Dibatalkan'];

    protected $table = 'surat_keluar';

    protected $attributes = ['status' => 'draf'];

    protected $fillable = ['klasifikasi_id', 'permohonan_id', 'gaya', 'perihal', 'tujuan', 'sifat', 'lampiran', 'isi',
        'tanggal_surat', 'status', 'catatan', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tanggal_surat' => 'date', 'disetujui_pada' => 'datetime', 'cap' => 'array'];
    }

    public function klasifikasi(): BelongsTo
    {
        return $this->belongsTo(Klasifikasi::class);
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Surat yang sudah diajukan atau bernomor tidak boleh diubah lagi. */
    public function bisaDiubah(): bool
    {
        return in_array($this->status, ['draf', 'revisi'], true);
    }

    public function scopeCari(Builder $q, ?string $kata): Builder
    {
        return $q->when($kata, fn ($x) => $x->whereAny(['nomor_surat', 'tujuan', 'perihal'], 'like', "%{$kata}%"));
    }
}
