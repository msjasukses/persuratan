<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Services\DatacenterService;
use App\Services\SuratService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PengaturanController extends Controller
{
    public function edit(DatacenterService $datacenter, SuratService $surat)
    {
        // Halaman ini dipakai memeriksa integrasi, jadi tampilkan data terbaru.
        Cache::forget('dc.sekolah');
        Cache::forget('dc.tahun_ajaran');

        return view('pengaturan', [
            'nilai' => collect(Pengaturan::BAWAAN)->map(fn ($_, $kunci) => Pengaturan::ambil($kunci)),
            'status' => $datacenter->status(),
            'profil' => $datacenter->sekolah(),
            'logo' => $surat->logo(),
            'contoh' => $surat->formatNomor(1, '421.3', today()),
        ]);
    }

    public function update(Request $r)
    {
        $data = $r->validate([
            'kop_instansi' => 'nullable|string|max:300',
            'kode_sekolah' => 'required|string|max:40',
            'format_nomor' => ['required', 'string', 'max:100', 'regex:/\{nomor\}/', 'regex:/\{tahun\}/'],
            'kota_surat' => 'nullable|string|max:60',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ], ['format_nomor.regex' => 'Format nomor harus memuat {nomor} dan {tahun} agar tidak ada nomor ganda.']);

        $data['tampilkan_ttd'] = $r->boolean('tampilkan_ttd') ? '1' : '0';
        unset($data['logo']);
        if ($r->hasFile('logo') || $r->boolean('hapus_logo')) {
            if ($lama = Pengaturan::ambil('logo')) {
                Storage::disk('local')->delete($lama);
            }
            $data['logo'] = $r->hasFile('logo') ? $r->file('logo')->store('logo', 'local') : '';
        }

        foreach ($data as $kunci => $nilai) {
            Pengaturan::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }

        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
