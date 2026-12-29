<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AkunAktif
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->user() && ! $r->user()->active) {
            Auth::logout();
            $r->session()->invalidate();

            return redirect('/masuk')->with('gagal', 'Akun ini sudah dinonaktifkan. Hubungi admin.');
        }
        $res = $next($r);
        $res->headers->set('X-Frame-Options', 'DENY');
        $res->headers->set('X-Content-Type-Options', 'nosniff');
        $res->headers->set('Referrer-Policy', 'same-origin');

        return $res;
    }
}
