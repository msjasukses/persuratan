<?php

namespace App\Console\Commands;

use App\Services\PenggunaService;
use Illuminate\Console\Command;

class SinkronGuru extends Command
{
    protected $signature = 'persuratan:sinkron-guru';

    protected $description = 'Salin daftar guru/staf dari Data Center sebagai pengguna dan penerima disposisi';

    public function handle(PenggunaService $pengguna): int
    {
        $this->info($pengguna->sinkronGuru().' guru/staf disinkronkan.');

        return self::SUCCESS;
    }
}
