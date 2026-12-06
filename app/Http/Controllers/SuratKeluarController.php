<?php

namespace App\Http\Controllers;

use App\Models\Klasifikasi;
use App\Models\Permohonan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TemplateSurat;
use App\Services\DatacenterService;
use App\Services\SuratService;
use App\Services\TemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SuratKeluarController extends Controller
{
    public function __construct(private SuratService $layanan, private TemplateService $template) {}

    public function index(Request $r)
    {
        return view('keluar.index', [
            'daftar' => SuratKeluar::with('klasifikasi')->cari($r->string('q')->toString())
                ->when($r->status, fn ($q, $s) => $q->where('status', $s))
                ->latest('tanggal_surat')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $r)
    {
        $permohonan = $r->permohonan ? Permohonan::with('pemohon', 'template')->where('status', 'baru')->findOrFail($r->permohonan) : null;

        return $this->formulir(new SuratKeluar(['tanggal_surat' => today(), 'sifat' => 'biasa', 'gaya' => 'dinas',
            'permohonan_id' => $permohonan?->id]), $permohonan);
    }

    public function store(Request $r)
    {
        return $this->lanjut($r, $this->layanan->buatKeluar($this->validasi($r), $r->user()));
    }

    public function show(SuratKeluar $surat)
    {
        return view('keluar.show', ['surat' => $surat->load('klasifikasi', 'pembuat', 'permohonan.pemohon', 'berkas', 'riwayat.user')]);
    }

    public function edit(SuratKeluar $surat)
    {
        abort_unless($surat->bisaDiubah(), 403, 'Surat ini sudah diajukan dan tidak dapat diubah.');

        return $this->formulir($surat);
    }

    public function update(Request $r, SuratKeluar $surat)
    {
        abort_unless($surat->bisaDiubah(), 403, 'Surat ini sudah diajukan dan tidak dapat diubah.');
        $surat->update(Arr::except($this->validasi($r), 'permohonan_id'));
        $surat->catat('Isi surat diubah');

        return $this->lanjut($r, $surat);
    }

    public function destroy(SuratKeluar $surat)
    {
        abort_unless($surat->bisaDiubah(), 403, 'Hanya draf yang dapat dihapus.');
        DB::transaction(function () use ($surat) {
            $surat->permohonan?->update(['status' => 'baru']);
            $surat->catat('Draf dihapus');
            $surat->delete();
        });

        return redirect()->route('keluar.index')->with('ok', 'Draf dihapus.');
    }

    public function ajukan(SuratKeluar $surat)
    {
        abort_unless($surat->bisaDiubah(), 403);
        $this->kirim($surat);

        return back()->with('ok', 'Surat diajukan ke kepala sekolah.');
    }

    public function setujui(Request $r, SuratKeluar $surat)
    {
        $this->layanan->setujui($surat, $r->user());

        return back()->with('ok', 'Surat disetujui dengan nomor '.$surat->fresh()->nomor_surat.'.');
    }

    public function revisi(Request $r, SuratKeluar $surat)
    {
        $data = $r->validate(['catatan' => 'required|string|max:500']);
        abort_unless($surat->status === 'diajukan', 403);
        $surat->update($data + ['status' => 'revisi']);
        $surat->catat('Diminta revisi', $data['catatan']);

        return back()->with('ok', 'Surat dikembalikan untuk direvisi.');
    }

    public function batal(Request $r, SuratKeluar $surat)
    {
        $this->layanan->batalkan($surat, $r->validate(['catatan' => 'required|string|max:500'])['catatan']);

        return back()->with('ok', 'Surat dibatalkan.');
    }

    public function berkas(Request $r, SuratKeluar $surat)
    {
        $data = $r->validate(['berkas' => 'required|array|max:5'] + BerkasController::ATURAN);
        $surat->simpanBerkas($data['berkas']);
        $surat->catat('Berkas ditambahkan');

        return back()->with('ok', 'Berkas ditambahkan.');
    }

    public function pdf(SuratKeluar $surat)
    {
        Gate::authorize('lihat-keluar', $surat);
        $nama = $surat->nomor_surat ? str_replace('/', '-', $surat->nomor_surat) : 'draf-'.$surat->id;

        return $this->layanan->pdf($surat)->stream('surat-'.Str::slug($nama).'.pdf');
    }

    /** Pencarian siswa/guru langsung ke Data Center. */
    public function subjek(Request $r, DatacenterService $datacenter)
    {
        $data = $r->validate(['tipe' => 'required|in:siswa,guru', 'q' => 'required|string|min:2|max:60']);

        try {
            return array_map(fn ($s) => Arr::only($s, ['id', 'nama', 'username', 'kelas', 'jabatan']), $datacenter->cari($data['tipe'], $data['q']));
        } catch (Throwable $e) {
            return $this->datacenterMati($e);
        }
    }

    /** Isi template dengan data subjek terpilih. */
    public function siapkan(Request $r, DatacenterService $datacenter)
    {
        $data = $r->validate([
            'template' => 'required|exists:template_surat,id',
            'id' => 'nullable|array|max:60', 'id.*' => 'integer',
            'keperluan' => 'nullable|string|max:500',
        ]);
        $template = TemplateSurat::findOrFail($data['template']);

        try {
            $subjek = $template->subjek === 'umum' ? [] : array_values(array_filter(
                array_map(fn ($id) => $datacenter->temukan($template->subjek, (int) $id), $data['id'] ?? [])));
        } catch (Throwable $e) {
            return $this->datacenterMati($e);
        }

        $tambahan = ['keperluan' => $data['keperluan'] ?? null];

        return [
            'isi' => $this->template->bersihkan($this->template->isi($template->isi, $subjek, $tambahan)),
            'perihal' => $this->template->isi($template->perihal, $subjek, $tambahan, false),
            'gaya' => $template->gaya,
            'klasifikasi_id' => $template->klasifikasi_id,
            'tujuan' => $subjek ? ($template->subjek === 'siswa' && $template->gaya === 'dinas' ? 'Orang Tua/Wali ' : '').$subjek[0]['nama'].(count($subjek) > 1 ? ' dkk.' : '') : '',
        ];
    }

    private function datacenterMati(Throwable $e)
    {
        Log::error('Permintaan ke Data Center gagal: '.$e->getMessage());

        return response()->json(['message' => 'Data Center tidak dapat dihubungi.'], 503);
    }

    private function formulir(SuratKeluar $surat, ?Permohonan $permohonan = null)
    {
        return view('keluar.form', [
            'surat' => $surat,
            'permohonan' => $permohonan,
            'klasifikasi' => Klasifikasi::orderBy('kode')->get(),
            'template' => TemplateSurat::where('is_aktif', true)->orderBy('nama')->get(['id', 'nama', 'subjek']),
        ]);
    }

    private function lanjut(Request $r, SuratKeluar $surat)
    {
        $surat->simpanBerkas($r->file('berkas', []));
        if ($r->aksi !== 'ajukan') {
            return redirect()->route('keluar.show', $surat)->with('ok', 'Draf disimpan.');
        }

        // Draf sudah tersimpan, jadi isian yang kurang dilengkapi dari halaman ubah.
        try {
            $this->kirim($surat);
        } catch (ValidationException $e) {
            return redirect()->route('keluar.edit', $surat)->withErrors($e->errors());
        }

        return redirect()->route('keluar.show', $surat)->with('ok', 'Surat diajukan ke kepala sekolah.');
    }

    private function kirim(SuratKeluar $surat): void
    {
        if ($kosong = $this->template->isianKosong($surat->isi.' '.$surat->perihal)) {
            throw ValidationException::withMessages(['isi' => 'Draf tersimpan, tetapi belum dapat diajukan. Lengkapi isian: '
                .implode(', ', array_map(fn ($k) => str_replace('_', ' ', $k), $kosong)).'.']);
        }
        $surat->update(['status' => 'diajukan']);
        $surat->catat('Diajukan untuk persetujuan');
    }

    private function validasi(Request $r): array
    {
        $r->merge(['isi' => $this->template->bersihkan((string) $r->isi)]);

        return Arr::except($r->validate([
            'klasifikasi_id' => 'required|exists:klasifikasi,id',
            'permohonan_id' => 'nullable|exists:permohonan,id',
            'gaya' => ['required', Rule::in(array_keys(TemplateSurat::GAYA))],
            'perihal' => 'required|string|max:250',
            'tujuan' => 'required|string|max:250',
            'sifat' => ['required', Rule::in(array_keys(SuratMasuk::SIFAT))],
            'lampiran' => 'nullable|string|max:100',
            'tanggal_surat' => 'required|date',
            'isi' => 'required|string|max:200000',
        ] + BerkasController::ATURAN), 'berkas');
    }
}
