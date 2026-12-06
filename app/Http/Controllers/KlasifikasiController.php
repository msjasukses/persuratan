<?php

namespace App\Http\Controllers;

use App\Models\Klasifikasi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TemplateSurat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KlasifikasiController extends Controller
{
    public function index()
    {
        return view('klasifikasi', ['daftar' => Klasifikasi::orderBy('kode')->get()]);
    }

    public function store(Request $r)
    {
        Klasifikasi::create($this->validasi($r));

        return back()->with('ok', 'Klasifikasi ditambahkan.');
    }

    public function update(Request $r, Klasifikasi $klasifikasi)
    {
        $klasifikasi->update($this->validasi($r, $klasifikasi));

        return back()->with('ok', 'Klasifikasi disimpan.');
    }

    public function destroy(Klasifikasi $klasifikasi)
    {
        $dipakai = SuratMasuk::withTrashed()->where('klasifikasi_id', $klasifikasi->id)->exists()
            || SuratKeluar::withTrashed()->where('klasifikasi_id', $klasifikasi->id)->exists()
            || TemplateSurat::where('klasifikasi_id', $klasifikasi->id)->exists();
        if ($dipakai) {
            return back()->withErrors(['kode' => "Klasifikasi {$klasifikasi->kode} masih dipakai oleh surat atau template."]);
        }
        $klasifikasi->delete();

        return back()->with('ok', 'Klasifikasi dihapus.');
    }

    private function validasi(Request $r, ?Klasifikasi $k = null): array
    {
        return $r->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('klasifikasi')->ignore($k)],
            'nama' => 'required|string|max:200',
        ]);
    }
}
