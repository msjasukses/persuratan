<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Berkas extends Model
{
    protected $table = 'berkas';

    protected $fillable = ['nama', 'path', 'mime', 'ukuran'];

    public function pemilik(): MorphTo
    {
        return $this->morphTo();
    }
}
