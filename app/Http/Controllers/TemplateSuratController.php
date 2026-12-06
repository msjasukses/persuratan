<?php

namespace App\Http\Controllers;

use App\Models\Klasifikasi;
use App\Models\Permohonan;
use App\Models\TemplateSurat;
use App\Services\TemplateService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TemplateSuratController extends Controller
{
    public function __construct(private TemplateService $layanan) {}

    public function index()
    {
        return view('template.index', ['daftar' => TemplateSurat::with('klasifikasi')->orderBy('nama')->get()]);
    }

    public function create()
    {
        return $this->formulir(new TemplateSurat(['subjek' => 'siswa', 'gaya' => 'keterangan', 'is_aktif' => true]));
    }

    public function store(Request $r)
    {
        TemplateSurat::create($this->validasi($r));

        return redirect()->route('template.index')->with('ok', 'Template ditambahkan.');
    }

    public function edit(TemplateSurat $template)
    {
        return $this->formulir($template);
    }

    public function update(Request $r, TemplateSurat $template)
    {
        $template->update($this->validasi($r));

        return redirect()->route('template.index')->with('ok', 'Template disimpan.');
    }

    public function destroy(TemplateSurat $template)
    {
        if (Permohonan::where('template_surat_id', $template->id)->exists()) {
            return back()->withErrors(['template' => 'Template sudah dipakai pada permohonan. Nonaktifkan saja.']);
        }
        $template->delete();

        return redirect()->route('template.index')->with('ok', 'Template dihapus.');
    }

    private function formulir(TemplateSurat $template)
    {
        return view('template.form', ['template' => $template, 'klasifikasi' => Klasifikasi::orderBy('kode')->get()]);
    }

    private function validasi(Request $r): array
    {
        $r->merge(['isi' => $this->layanan->bersihkan((string) $r->isi)]);

        return $r->validate([
            'nama' => 'required|string|max:150',
            'klasifikasi_id' => 'required|exists:klasifikasi,id',
            'subjek' => ['required', Rule::in(array_keys(TemplateSurat::SUBJEK))],
            'gaya' => ['required', Rule::in(array_keys(TemplateSurat::GAYA))],
            'perihal' => 'required|string|max:250',
            'isi' => 'required|string|max:200000',
        ]) + [
            'bisa_diajukan' => $r->boolean('bisa_diajukan') && $r->subjek !== 'umum',
            'is_aktif' => $r->boolean('is_aktif'),
        ];
    }
}
