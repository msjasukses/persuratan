<?php

namespace App\Http\Controllers;

use App\Models\Permohonan;
use App\Models\TemplateSurat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermohonanController extends Controller
{
    public function index(Request $r)
    {
        $user = $r->user();

        return view('permohonan.index', [
            'daftar' => Permohonan::with('pemohon', 'template', 'surat')
                ->when(! $user->adalahStaf(), fn ($q) => $q->where('pemohon_id', $user->id))
                ->when($r->status, fn ($q, $s) => $q->where('status', $s))
                ->orderByRaw("status = 'baru' desc")->latest('id')->paginate(15)->withQueryString(),
            'template' => $user->can('mohon') ? TemplateSurat::untukPemohon($user)->orderBy('nama')->get() : collect(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'template_surat_id' => ['required', Rule::in(TemplateSurat::untukPemohon($r->user())->pluck('id'))],
            'keperluan' => 'required|string|max:500',
        ]);

        $ganda = Permohonan::where('pemohon_id', $r->user()->id)->where('template_surat_id', $data['template_surat_id'])
            ->whereIn('status', ['baru', 'diproses'])->exists();
        if ($ganda) {
            return back()->withInput()->withErrors(['template_surat_id' => 'Permohonan surat ini masih diproses.']);
        }

        Permohonan::create($data + ['pemohon_id' => $r->user()->id, 'status' => 'baru']);

        return back()->with('ok', 'Permohonan dikirim ke Tata Usaha.');
    }

    public function tolak(Request $r, Permohonan $permohonan)
    {
        abort_unless($permohonan->status === 'baru', 403);
        $permohonan->update($r->validate(['catatan' => 'required|string|max:500']) + ['status' => 'ditolak']);

        return back()->with('ok', 'Permohonan ditolak.');
    }
}
