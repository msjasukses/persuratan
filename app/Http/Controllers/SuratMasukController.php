<?php

namespace App\Http\Controllers;

use App\Models\Klasifikasi;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\SuratService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SuratMasukController extends Controller
{
    public function index(Request $r)
    {
        return view('masuk.index', [
            'daftar' => SuratMasuk::with('klasifikasi')->withCount('berkas')
                ->cari($r->string('q')->toString())
                ->when($r->status, fn ($q, $s) => $q->where('status', $s))
                ->when($r->sifat, fn ($q, $s) => $q->where('sifat', $s))
                ->latest('tanggal_terima')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('masuk.form', ['surat' => new SuratMasuk(['tanggal_terima' => today(), 'sifat' => 'biasa']),
            'klasifikasi' => Klasifikasi::orderBy('kode')->get()]);
    }

    public function store(Request $r, SuratService $layanan)
    {
        $data = $this->validasi($r);
        $surat = $layanan->catatMasuk(Arr::except($data, 'berkas'), $r->user());
        $surat->simpanBerkas($data['berkas'] ?? []);

        return redirect()->route('masuk.show', $surat)->with('ok', "Surat dicatat dengan nomor agenda {$surat->nomor_agenda}.");
    }

    public function show(Request $r, SuratMasuk $surat)
    {
        Gate::authorize('lihat-masuk', $surat);
        $surat->disposisi()->where('kepada_id', $r->user()->id)->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);

        return view('masuk.show', [
            'surat' => $surat->load('klasifikasi', 'berkas', 'disposisi.dari', 'disposisi.kepada', 'riwayat.user'),
            'pegawai' => $r->user()->adalahStaf() ? User::pegawai()->get() : collect(),
        ]);
    }

    public function edit(SuratMasuk $surat)
    {
        return view('masuk.form', ['surat' => $surat, 'klasifikasi' => Klasifikasi::orderBy('kode')->get()]);
    }

    public function update(Request $r, SuratMasuk $surat)
    {
        $data = $this->validasi($r, $surat);
        $surat->update(Arr::except($data, 'berkas'));
        $surat->simpanBerkas($data['berkas'] ?? []);
        $surat->catat('Data surat diubah');

        return redirect()->route('masuk.show', $surat)->with('ok', 'Perubahan disimpan.');
    }

    public function selesai(SuratMasuk $surat)
    {
        $surat->update(['status' => 'selesai']);
        $surat->catat('Surat ditandai selesai');

        return back()->with('ok', 'Surat ditandai selesai.');
    }

    public function destroy(SuratMasuk $surat)
    {
        $surat->catat('Surat dihapus');
        $surat->delete();

        return redirect()->route('masuk.index')->with('ok', 'Surat dihapus.');
    }

    private function validasi(Request $r, ?SuratMasuk $surat = null): array
    {
        $aturanTerima = ['required', 'date', 'after_or_equal:tanggal_surat', 'before_or_equal:today'];
        // Nomor agenda berlaku per tahun, jadi tahunnya tidak boleh bergeser.
        if ($surat) {
            $aturanTerima[] = function ($kolom, $nilai, $tolak) use ($surat) {
                if ((int) date('Y', strtotime($nilai)) !== (int) $surat->tahun) {
                    $tolak("Tanggal terima harus tetap pada tahun {$surat->tahun}.");
                }
            };
        }

        return $r->validate([
            'nomor_surat' => 'required|string|max:150',
            'asal' => 'required|string|max:200',
            'perihal' => 'required|string|max:250',
            'ringkasan' => 'nullable|string|max:3000',
            'tanggal_surat' => 'required|date',
            'tanggal_terima' => $aturanTerima,
            'sifat' => ['required', Rule::in(array_keys(SuratMasuk::SIFAT))],
            'klasifikasi_id' => 'nullable|exists:klasifikasi,id',
        ] + BerkasController::ATURAN);
    }
}
