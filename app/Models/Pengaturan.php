<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    public const BAWAAN = [
        'kop_instansi' => '',
        'kode_sekolah' => 'SEKOLAH',
        'format_nomor' => '{nomor}/{klasifikasi}/{sekolah}/{bulan}/{tahun}',
        'kota_surat' => '',
        'tampilkan_ttd' => '0',
        'logo' => '',
    ];

    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    public static function ambil(string $kunci): string
    {
        return (string) (static::find($kunci)?->nilai ?? self::BAWAAN[$kunci] ?? '');
    }
}
