<?php

namespace App\Models\Concerns;

use App\Models\Berkas;
use App\Models\Riwayat;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;

/** Lampiran berkas dan catatan riwayat untuk surat masuk maupun keluar. */
trait PunyaArsip
{
    public function berkas(): MorphMany
    {
        return $this->morphMany(Berkas::class, 'pemilik');
    }

    public function riwayat(): MorphMany
    {
        return $this->morphMany(Riwayat::class, 'subjek')->latest('id');
    }

    public function catat(string $aksi, ?string $keterangan = null): void
    {
        $this->riwayat()->create(['user_id' => auth()->id(), 'aksi' => $aksi, 'keterangan' => $keterangan]);
    }

    /** @param  array<int, UploadedFile>  $unggahan */
    public function simpanBerkas(array $unggahan): void
    {
        foreach ($unggahan as $file) {
            $this->berkas()->create([
                'nama' => mb_substr($file->getClientOriginalName(), -200),
                'path' => $file->store('surat/'.now()->format('Y/m'), 'local'),
                'mime' => $file->getMimeType(),
                'ukuran' => $file->getSize(),
            ]);
        }
    }
}
