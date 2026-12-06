<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\SuratMasuk;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BerkasController extends Controller
{
    public const ATURAN = ['berkas' => 'nullable|array|max:5', 'berkas.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240'];

    public function show(Berkas $berkas)
    {
        abort_unless($berkas->pemilik, 404);
        Gate::authorize($berkas->pemilik instanceof SuratMasuk ? 'lihat-masuk' : 'lihat-keluar', $berkas->pemilik);

        return Storage::disk('local')->response($berkas->path, $berkas->nama, [
            'Content-Type' => $berkas->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Berkas $berkas)
    {
        $berkas->pemilik?->catat('Berkas dihapus', $berkas->nama);
        Storage::disk('local')->delete($berkas->path);
        $berkas->delete();

        return back()->with('ok', 'Berkas dihapus.');
    }
}
