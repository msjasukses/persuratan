<?php

namespace App\Models;

use App\Models\Concerns\PunyaArsip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratMasuk extends Model
{
    use PunyaArsip, SoftDeletes;

    public const SIFAT = ['biasa' => 'Biasa', 'penting' => 'Penting', 'segera' => 'Segera', 'rahasia' => 'Rahasia'];

    public const STATUS = ['baru' => 'Belum didisposisi', 'disposisi' => 'Dalam disposisi', 'selesai' => 'Selesai'];

    protected $table = 'surat_masuk';

    protected $attributes = ['status' => 'baru'];

    protected $fillable = ['tahun', 'nomor_agenda', 'nomor_surat', 'asal', 'perihal', 'ringkasan', 'tanggal_surat',
        'tanggal_terima', 'sifat', 'klasifikasi_id', 'status', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tanggal_surat' => 'date', 'tanggal_terima' => 'date'];
    }

    public function klasifikasi(): BelongsTo
    {
        return $this->belongsTo(Klasifikasi::class);
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(Disposisi::class);
    }

    public function scopeCari(Builder $q, ?string $kata): Builder
    {
        return $q->when($kata, fn ($x) => $x->whereAny(['nomor_surat', 'asal', 'perihal', 'ringkasan'], 'like', "%{$kata}%"));
    }
}
