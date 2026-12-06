<?php

namespace App\Http\Controllers;

use App\Models\Disposisi;
use App\Models\Permohonan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $r)
    {
        $user = $r->user();
        if (! $user->adalahStaf()) {
            return redirect()->route($user->berperan('siswa') ? 'permohonan.index' : 'disposisi.index');
        }

        $mulai = now()->startOfMonth()->subMonths(11);
        $perBulan = fn ($kueri, string $kolom) => $kueri->where($kolom, '>=', $mulai)->pluck($kolom)
            ->countBy(fn ($tanggal) => $tanggal->format('Y-m'));
        $masuk = $perBulan(SuratMasuk::query(), 'tanggal_terima');
        $keluar = $perBulan(SuratKeluar::where('status', 'disetujui'), 'tanggal_surat');

        $grafik = collect(range(0, 11))->map(function ($i) use ($mulai, $masuk, $keluar) {
            $bulan = $mulai->copy()->addMonths($i);

            return ['bulan' => $bulan->translatedFormat('M'), 'lengkap' => $bulan->translatedFormat('F Y'),
                'masuk' => $masuk[$bulan->format('Y-m')] ?? 0, 'keluar' => $keluar[$bulan->format('Y-m')] ?? 0];
        });

        return view('beranda', [
            'grafik' => $grafik,
            'angka' => [
                'masuk' => $grafik->last()['masuk'],
                'keluar' => $grafik->last()['keluar'],
                'menunggu' => SuratKeluar::where('status', 'diajukan')->count(),
                'disposisi' => Disposisi::whereHas('surat')->whereNull('selesai_pada')->count(),
            ],
            'belumDisposisi' => SuratMasuk::where('status', 'baru')->oldest('tanggal_terima')->limit(5)->get(),
            'menunggu' => SuratKeluar::whereIn('status', $user->can('setujui') ? ['diajukan'] : ['diajukan', 'revisi'])
                ->oldest('updated_at')->limit(5)->get(),
            'permohonan' => $user->can('kelola')
                ? Permohonan::with('pemohon', 'template')->where('status', 'baru')->oldest()->limit(5)->get() : collect(),
        ]);
    }
}
