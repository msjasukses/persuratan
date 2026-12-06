<?php

namespace App\Providers;

use App\Models\Disposisi;
use App\Models\Permohonan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\DatacenterService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('admin', fn (User $u) => $u->berperan('admin'));
        Gate::define('staf', fn (User $u) => $u->adalahStaf());
        Gate::define('kelola', fn (User $u) => $u->berperan('admin', 'tu'));
        Gate::define('setujui', fn (User $u) => $u->berperan('kepala'));
        Gate::define('pegawai', fn (User $u) => ! $u->berperan('siswa'));
        Gate::define('mohon', fn (User $u) => $u->dc_id !== null && ! $u->adalahStaf());

        Gate::define('lihat-masuk', fn (User $u, SuratMasuk $s) => $u->adalahStaf()
            || $s->disposisi()->where('kepada_id', $u->id)->exists());

        Gate::define('lihat-keluar', fn (User $u, SuratKeluar $s) => $u->adalahStaf()
            || ($s->status === 'disetujui' && $s->permohonan?->pemohon_id === $u->id));

        Paginator::defaultView('components.halaman');

        View::composer('layouts.aplikasi', function ($view) {
            $u = auth()->user();
            $view->with([
                'sekolah' => app(DatacenterService::class)->sekolah(),
                'hitung' => [
                    'masuk' => $u->adalahStaf() ? SuratMasuk::where('status', 'baru')->count() : 0,
                    'keluar' => $u->berperan('kepala') ? SuratKeluar::where('status', 'diajukan')->count()
                        : ($u->can('kelola') ? SuratKeluar::where('status', 'revisi')->count() : 0),
                    'disposisi' => $u->can('pegawai') ? Disposisi::whereHas('surat')->where('kepada_id', $u->id)->whereNull('selesai_pada')->count() : 0,
                    'permohonan' => $u->can('kelola') ? Permohonan::where('status', 'baru')->count() : 0,
                ],
            ]);
        });
    }
}
