<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Penghubung aplikasi Android dengan server. Memakai sesi login yang sama dengan halaman web. */
class AplikasiController extends Controller
{
    public static function dariAplikasi(Request $r): bool { return str_contains((string) $r->userAgent(), 'RedaksiKoben/'); }

    /** Dipanggil berkala oleh aplikasi untuk mengambil pemberitahuan baru dan token unggah. */
    public function keadaan(Request $r)
    {
        $u = $r->user();
        if (! $u) return response()->json(['masuk' => false])->header('Cache-Control', 'no-store');
        $sejak = (int) $r->input("sejak", -1);
        $akhir = (int) $u->notifs()->max('id');
        // Pertama kali dipasang, notifikasi lama tidak dimunculkan semua.
        $baru = $sejak >= 0 ? $u->notifs()->where('id', '>', $sejak)->whereNull('read_at')->orderBy('id')->take(8)->get() : collect();

        return response()->json(['masuk' => true, 'akun' => $u->id, 'token' => csrf_token(), 'akhir' => $akhir,
            'notif' => $baru->map(fn ($n) => ['id' => $n->id, 'judul' => $n->title, 'isi' => $n->body, 'url' => $n->url ?: '/notifikasi'])])->header('Cache-Control', 'no-store');
    }

    public static function versi(): ?array
    {
        $f = public_path('unduh/android.json');

        return is_file($f) && is_file(public_path('unduh/redaksi-koben.apk')) ? json_decode(file_get_contents($f), true) : null;
    }

    public function halaman() { return view('android', ['v' => self::versi()]); }
}
