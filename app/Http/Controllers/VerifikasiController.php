<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;

/** Halaman publik yang dibuka dari kode QR pada surat. */
class VerifikasiController extends Controller
{
    public function __invoke(string $kode)
    {
        $surat = SuratKeluar::where('kode_verifikasi', $kode)->first();

        return response()->view('verifikasi', compact('surat'), $surat ? 200 : 404);
    }
}
