<?php

namespace App\Http\Controllers;

use App\Mail\Pemberitahuan;
use App\Models\User;
use App\Support\Edisi;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password as Aturan;

class AuthController extends Controller
{
    public function form() { return view('auth.masuk', ['k' => Edisi::kepala()]); }

    public function masuk(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required']);
        $email = mb_strtolower($d['email']);
        $kunci = 'masuk:'.$email.'|'.$r->ip();
        $ip = 'masuk-ip:'.$r->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5) || RateLimiter::tooManyAttempts($ip, 30)) {
            return back()->withInput(['email' => $email])->withErrors(['email' => 'Terlalu banyak percobaan. Tunggu beberapa menit, lalu coba lagi.']);
        }
        if (! Auth::attempt(['email' => $email, 'password' => $d['password'], 'active' => true], true)) {
            RateLimiter::hit($kunci, 300);
            RateLimiter::hit($ip, 300);

            return back()->withInput(['email' => $email])->withErrors(['email' => 'Email atau kata sandi salah.']);
        }
        RateLimiter::clear($kunci);
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    public function keluar(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/masuk');
    }

    public function lupa() { return view('auth.lupa', ['k' => Edisi::kepala()]); }

    public function kirimLupa(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        $u = User::where('email', mb_strtolower($r->email))->where('active', true)->first();
        if ($u && Notify::emailAktif()) self::emailSandi($u, 'Buat kata sandi baru', 'Ada permintaan membuat kata sandi baru untuk akunmu. Abaikan email ini kalau bukan kamu yang meminta.');

        return back()->with('ok', Notify::emailAktif()
            ? 'Kalau email itu terdaftar, tautannya sudah dikirim. Cek kotak masuk dan folder spam.'
            : 'Pengiriman email belum diaktifkan. Minta tautan kata sandi baru ke admin.');
    }

    public static function tautanSandi(User $u): string
    {
        return url('/sandi/'.Password::createToken($u).'?email='.urlencode($u->email));
    }

    public static function emailSandi(User $u, string $judul, string $isi): bool
    {
        try {
            Mail::to($u->email)->send(new Pemberitahuan($judul, $isi, self::tautanSandi($u), 'Buat kata sandi'));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    public function sandi(Request $r, string $token)
    {
        return view('auth.sandi', ['token' => $token, 'email' => $r->email, 'k' => Edisi::kepala()]);
    }

    public function simpanSandi(Request $r)
    {
        $d = $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', Aturan::min(8)]]);
        $s = Password::reset($d + ['password_confirmation' => $r->password_confirmation], function (User $u, string $p) {
            $u->forceFill(['password' => $p, 'remember_token' => null])->save();
        });
        if ($s !== Password::PASSWORD_RESET) return back()->withErrors(['password' => 'Tautan ini sudah dipakai atau kedaluwarsa. Minta tautan baru ke admin.']);

        return redirect('/masuk')->with('ok', 'Kata sandi tersimpan. Silakan masuk.');
    }

    /** Admin pertama. Hanya bisa dibuka lewat tautan bertanda tangan dari `php artisan koben:mulai`. */
    public function mulai(Request $r)
    {
        abort_unless($r->hasValidSignature() && ! User::whereJsonContains('roles', 'admin')->exists(), 403);

        return view('auth.mulai', ['aksi' => $r->fullUrl(), 'k' => Edisi::kepala()]);
    }

    public function simpanMulai(Request $r)
    {
        abort_unless($r->hasValidSignature() && ! User::whereJsonContains('roles', 'admin')->exists(), 403);
        $d = $r->validate(['name' => 'required|max:100', 'email' => 'required|email|max:190', 'password' => ['required', 'confirmed', Aturan::min(8)]]);
        $u = User::create(['name' => $d['name'], 'email' => mb_strtolower($d['email']), 'password' => $d['password'], 'roles' => ['admin'], 'work_days' => [], 'start_date' => today(), 'active' => true]);
        Auth::login($u, true);
        $r->session()->regenerate();

        return redirect('/admin/edisi')->with('ok', 'Akun admin siap. Mulai dengan mengisi nomor edisi yang sedang dikerjakan.');
    }

    public static function tautanMulai(): string { return URL::temporarySignedRoute('mulai', now()->addDays(3)); }
}
