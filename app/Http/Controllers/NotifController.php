<?php

namespace App\Http\Controllers;

use App\Support\Push;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotifController extends Controller
{
    public function index(Request $r)
    {
        $d = $r->user()->notifs()->latest('id')->take(60)->get();
        $r->user()->notifs()->whereNull('read_at')->update(['read_at' => now()]);

        return view('notifikasi', ['daftar' => $d, 'kunci' => Push::publicKey()]);
    }

    /** Dibaca service worker saat dibangunkan layanan push. */
    public function terbaru(Request $r)
    {
        $n = $r->user()?->notifs()->latest('id')->first();

        return response()->json($n ? ['judul' => $n->title, 'isi' => $n->body, 'url' => $n->url ?: '/'] : ['judul' => 'Redaksi Koben', 'isi' => 'Ada pemberitahuan baru.', 'url' => '/notifikasi'])->header('Cache-Control', 'no-store');
    }

    public function langganan(Request $r)
    {
        $e = $r->validate(['endpoint' => 'required|url:https|max:1000'])['endpoint'];
        // Hanya layanan push milik peramban, supaya server tidak bisa disuruh menghubungi alamat lain.
        abort_unless(preg_match('/(^|\.)(googleapis\.com|push\.services\.mozilla\.com|push\.apple\.com|notify\.windows\.com)$/i', (string) parse_url($e, PHP_URL_HOST)), 422, 'Peramban ini belum didukung.');
        DB::table('push_subscriptions')->updateOrInsert(['hash' => hash('sha256', $e)], ['user_id' => $r->user()->id, 'endpoint' => $e, 'updated_at' => now(), 'created_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
