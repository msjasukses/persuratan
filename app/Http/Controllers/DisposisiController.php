<?php

namespace App\Http\Controllers;

use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\SuratService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DisposisiController extends Controller
{
    public function index(Request $r)
    {
        $selesai = $r->boolean('selesai');

        return view('disposisi.index', [
            'selesai' => $selesai,
            'daftar' => $r->user()->disposisi()->with('surat', 'dari')->whereHas('surat')
                ->when($selesai, fn ($q) => $q->whereNotNull('selesai_pada')->latest('selesai_pada'),
                    fn ($q) => $q->whereNull('selesai_pada')->orderByRaw('batas_waktu is null')->orderBy('batas_waktu')->latest('id'))
                ->paginate(15)->withQueryString(),
        ]);
    }

    public function store(Request $r, SuratMasuk $surat)
    {
        $data = $r->validate([
            'kepada' => 'required|array|min:1',
            'kepada.*' => [Rule::exists('users', 'id')->where('is_aktif', true)->whereNot('peran', 'siswa')],
            'instruksi' => ['required', Rule::in(Disposisi::INSTRUKSI)],
            'catatan' => 'nullable|string|max:1000',
            'batas_waktu' => 'nullable|date|after_or_equal:today',
        ]);

        DB::transaction(function () use ($data, $surat, $r) {
            foreach (array_unique($data['kepada']) as $id) {
                $surat->disposisi()->create(['dari_id' => $r->user()->id, 'kepada_id' => $id, 'instruksi' => $data['instruksi'],
                    'catatan' => $data['catatan'] ?? null, 'batas_waktu' => $data['batas_waktu'] ?? null]);
            }
            $surat->update(['status' => 'disposisi']);
            $surat->catat('Disposisi: '.$data['instruksi'], mb_substr('Kepada '.User::findMany($data['kepada'])->pluck('name')->join(', '), 0, 450));
        });

        return back()->with('ok', 'Disposisi dikirim.');
    }

    public function update(Request $r, Disposisi $disposisi)
    {
        abort_unless($disposisi->kepada_id === $r->user()->id && ! $disposisi->selesai_pada, 403);
        $data = $r->validate(['tindak_lanjut' => 'required|string|max:2000']);

        DB::transaction(function () use ($disposisi, $data) {
            $surat = SuratMasuk::lockForUpdate()->findOrFail($disposisi->surat_masuk_id);
            $disposisi->update($data + ['selesai_pada' => now()]);
            $surat->catat('Disposisi ditindaklanjuti', mb_substr($data['tindak_lanjut'], 0, 450));
            if ($surat->disposisi()->whereNull('selesai_pada')->doesntExist()) {
                $surat->update(['status' => 'selesai']);
            }
        });

        return back()->with('ok', 'Tindak lanjut dikirim.');
    }

    public function lembar(SuratMasuk $surat, SuratService $layanan)
    {
        return Pdf::loadView('pdf.disposisi', [
            'surat' => $surat->load('klasifikasi', 'disposisi.dari', 'disposisi.kepada'),
            'cap' => $layanan->cap(), 'logo' => $layanan->logo(),
        ])->setPaper('a4')->stream("disposisi-{$surat->tahun}-{$surat->nomor_agenda}.pdf");
    }
}
