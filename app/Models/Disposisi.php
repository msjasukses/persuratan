<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Disposisi extends Model
{
    public const INSTRUKSI = ['Untuk ditindaklanjuti', 'Untuk diketahui', 'Hadiri / wakili', 'Siapkan jawaban',
        'Koordinasikan', 'Edarkan / umumkan', 'Arsipkan'];

    protected $table = 'disposisi';

    protected $fillable = ['dari_id', 'kepada_id', 'instruksi', 'catatan', 'batas_waktu', 'dibaca_pada', 'selesai_pada', 'tindak_lanjut'];

    protected function casts(): array
    {
        return ['batas_waktu' => 'date', 'dibaca_pada' => 'datetime', 'selesai_pada' => 'datetime'];
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id');
    }

    public function dari(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dari_id');
    }

    public function kepada(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kepada_id');
    }

    public function getStatusAttribute(): string
    {
        return match (true) {
            $this->selesai_pada !== null => 'selesai',
            (bool) $this->batas_waktu?->lt(today()) => 'terlambat',
            $this->dibaca_pada !== null => 'dibaca',
            default => 'belum_dibaca',
        };
    }
}
