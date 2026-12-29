<?php

namespace App\Support;

use App\Mail\Pemberitahuan;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/** Satu pintu untuk pemberitahuan: di aplikasi, ke perangkat, dan email. */
class Notify
{
    public static function emailAktif(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    public static function kirim(User $u, string $judul, string $isi, string $url = '/', bool $email = true): void
    {
        $u->notifs()->create(['title' => $judul, 'body' => mb_substr($isi, 0, 500), 'url' => $url]);
        $kerja = function () use ($u, $judul, $isi, $url, $email) {
            Push::send($u);
            if ($email && self::emailAktif()) {
                try {
                    Mail::to($u->email)->send(new Pemberitahuan($judul, $isi, url($url)));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        };
        // Di web, kirim setelah halaman dibalas supaya pengguna tidak menunggu.
        app()->runningInConsole() ? $kerja() : app()->terminating($kerja);
    }

    public static function peran(string $peran, string $judul, string $isi, string $url = '/', ?int $kecuali = null): void
    {
        foreach (User::withRole($peran) as $u) {
            if ($u->id !== $kecuali) self::kirim($u, $judul, $isi, $url);
        }
    }
}
