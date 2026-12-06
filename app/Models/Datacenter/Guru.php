<?php

namespace App\Models\Datacenter;

class Guru extends DatacenterModel
{
    protected $table = 'guru';

    protected function casts(): array
    {
        return ['is_aktif' => 'boolean', 'locked_until' => 'datetime'];
    }
}
