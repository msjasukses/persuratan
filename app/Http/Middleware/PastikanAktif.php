<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keluarkan sesi yang masih terbuka ketika akunnya dinonaktifkan. */
class PastikanAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_aktif) {
            auth()->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['username' => 'Akun Anda sudah tidak aktif.']);
        }

        return $next($request);
    }
}
