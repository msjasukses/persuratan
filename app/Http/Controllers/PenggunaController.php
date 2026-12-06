<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PenggunaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class PenggunaController extends Controller
{
    private const PERAN = ['admin', 'tu', 'kepala', 'guru'];

    public function index(Request $r)
    {
        return view('pengguna', [
            'daftar' => User::query()
                ->when($r->q, fn ($q, $kata) => $q->whereAny(['name', 'username'], 'like', "%{$kata}%"))
                ->when($r->peran, fn ($q, $p) => $q->where('peran', $p), fn ($q) => $q->where('peran', '!=', 'siswa'))
                ->orderBy('name')->paginate(25)->withQueryString(),
        ]);
    }

    public function store(Request $r)
    {
        User::create($r->validate([
            'name' => 'required|string|max:150',
            'username' => 'required|alpha_dash|max:60|unique:users',
            'password' => 'required|string|min:8|max:72',
            'peran' => ['required', Rule::in(self::PERAN)],
            'jabatan' => 'nullable|string|max:150',
        ]));

        return back()->with('ok', 'Pengguna ditambahkan.');
    }

    public function update(Request $r, User $pengguna)
    {
        if ($pengguna->is($r->user())) {
            return back()->withErrors(['peran' => 'Anda tidak dapat mengubah peran atau status akun sendiri.']);
        }
        abort_if($pengguna->berperan('siswa'), 403);

        $data = $r->validate(['peran' => ['required', Rule::in(self::PERAN)], 'password' => 'nullable|string|min:8|max:72']);
        $ubah = ['peran' => $data['peran']];

        // Identitas, status, dan sandi akun Data Center diatur di sana.
        if (! $pengguna->dc_id) {
            $ubah['is_aktif'] = $r->boolean('is_aktif');
            if ($data['password'] ?? null) {
                $ubah['password'] = $data['password'];
            }
        }
        $pengguna->update($ubah);

        return back()->with('ok', "Akun {$pengguna->name} diperbarui.");
    }

    public function sinkron(PenggunaService $layanan)
    {
        try {
            return back()->with('ok', $layanan->sinkronGuru().' guru/staf disinkronkan dari Data Center.');
        } catch (Throwable $e) {
            Log::error('Sinkron guru gagal: '.$e->getMessage());

            return back()->withErrors(['sinkron' => 'Sinkronisasi gagal. Periksa koneksi Data Center di menu Pengaturan; rinciannya ada di log aplikasi.']);
        }
    }
}
