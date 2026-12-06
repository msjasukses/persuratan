<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DatacenterService;
use App\Services\PenggunaService;
use App\Services\SuratService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function form(DatacenterService $datacenter, SuratService $surat)
    {
        try {
            $sekolah = $datacenter->sekolah();
            $logo = $surat->logo();
        } catch (Throwable $e) {
            // Halaman login tetap tampil walau Data Center sedang tidak bisa dihubungi.
            Log::warning('Profil sekolah untuk halaman login gagal dimuat: '.$e->getMessage());
            $sekolah = [];
            $logo = null;
        }

        return view('auth.login', compact('sekolah', 'logo'));
    }

    public function masuk(Request $r, DatacenterService $datacenter, PenggunaService $pengguna)
    {
        $data = $r->validate(['username' => 'required|string|max:60', 'password' => 'required|string|max:100']);

        $kunci = 'login:'.Str::lower($data['username']).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $this->gagal('Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');
        }
        RateLimiter::hit($kunci, 120);

        $user = User::where('username', $data['username'])->whereNotNull('password')->first();

        if ($user) {
            if (! Hash::check($data['password'], $user->password)) {
                $this->gagal('Nama pengguna atau kata sandi salah.');
            }
        } else {
            try {
                $hasil = $datacenter->verifikasi($data['username'], $data['password']);
            } catch (Throwable $e) {
                Log::error('Verifikasi login ke Data Center gagal: '.$e->getMessage());
                $this->gagal('Data Center tidak dapat dihubungi. Coba lagi sebentar lagi.');
            }
            if (! $hasil['ok']) {
                $this->gagal($hasil['pesan']);
            }
            $user = $pengguna->dariDatacenter($hasil['data']);
        }

        if (! $user->is_aktif) {
            $this->gagal('Akun Anda sudah tidak aktif.');
        }

        RateLimiter::clear($kunci);
        auth()->login($user, $r->boolean('ingat'));
        $r->session()->regenerate();
        $user->update(['terakhir_login' => now()]);

        return redirect()->intended(route('beranda'));
    }

    public function keluar(Request $r)
    {
        auth()->logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function formSandi(Request $r)
    {
        abort_if($r->user()->password === null, 404);

        return view('auth.sandi');
    }

    public function ubahSandi(Request $r)
    {
        abort_if($r->user()->password === null, 404);
        $data = $r->validate([
            'sandi_lama' => 'required|current_password',
            'sandi_baru' => 'required|string|min:8|max:72|confirmed',
        ]);
        $r->user()->update(['password' => $data['sandi_baru']]);

        return back()->with('ok', 'Kata sandi diperbarui.');
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['username' => $pesan]);
    }
}
