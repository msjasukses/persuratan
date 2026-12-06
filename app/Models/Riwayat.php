<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Riwayat extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'riwayat';

    protected $fillable = ['user_id', 'aksi', 'keterangan'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
