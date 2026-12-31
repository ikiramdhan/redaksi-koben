<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Edition;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Edisi
{
    /** Isi kepala koran di halaman login. */
    public static function kepala(): ?array
    {
        if (! $e = Edition::current()) return null;
        $d = $e->deadline;
        $lewat = $d->isPast();
        $t = $lewat ? now() : $d;

        return [
            'edisi' => $e,
            'pekan' => 'Pekan '.$e->weekNumber().'/'.$d->translatedFormat('F Y'),
            'panjang' => 'Th.'.Hijriah::romawi($d->year).'/Pekan '.$e->weekNumber().'/'.$d->translatedFormat('F Y').'/'.Hijriah::teks($d),
            'tanggal' => $t->day,
            'hari' => $t->translatedFormat('l'),
            'atas' => $lewat ? 'Hari ini' : 'Deadline',
            'bawah' => $lewat ? $t->translatedFormat('F') : $d->translatedFormat('M').', '.$d->format('H.i'),
            'pesan' => $lewat || now()->startOfDay()->diffInDays($d->copy()->startOfDay()) > 2
                ? 'Sekarang Edisi '.$e->number.', '.$e->weekText().'.'
                : 'Deadline Edisi '.$e->number.' '.$e->deadlineText().'.',
        ];
    }

    /** Menutup edisi, memindahkan naskah yang belum terpakai, lalu membuka edisi berikutnya. */
    public static function selesaikan(Edition $e): Edition
    {
        $baru = DB::transaction(function () use ($e) {
            $e = Edition::lockForUpdate()->findOrFail($e->id);
            abort_if($e->status !== 'terbuka', 409, 'Edisi ini sudah selesai.');
            $selesai = $e->pages()->where('status', 'selesai')->count();
            abort_if($selesai < 12, 422, 'Masih ada '.(12 - $selesai).' halaman yang belum selesai.');
            $e->update(['status' => 'selesai', 'finished_at' => now()]);

            $baru = Edition::where('number', '>', $e->number)->orderBy('number')->first()
                ?? Edition::create(['number' => $e->number + 1, 'deadline' => self::deadlineBerikut($e)]);
            $baru->update(['status' => 'terbuka', 'finished_at' => null]);

            Article::where('edition_id', $e->id)->whereNotIn('status', ['selesai', 'ditolak'])
                ->update(['edition_id' => $baru->id, 'page' => null, 'position' => null, 'cut_at' => null, 'cut_by' => null]);

            return $baru;
        });

        foreach (User::withRole('kontributor') as $u) {
            Notify::kirim($u, 'Edisi '.$baru->number.' sudah dibuka', 'Naskah untuk Edisi '.$baru->number.' sudah bisa dikirim. Deadline '.$baru->deadline->translatedFormat('l, j F, H.i').'.', '/naskah');
        }

        return $baru;
    }

    /** Hari deadline mingguan setelah deadline edisi ini, dan tidak pernah di masa lalu. */
    public static function deadlineBerikut(Edition $e): \Illuminate\Support\Carbon
    {
        [$h, $m] = explode(':', Setelan::get('jam_deadline'));
        $d = $e->deadline->copy()->next((int) Setelan::get('hari_deadline'))->setTime((int) $h, (int) $m);
        while ($d->isPast()) $d->addWeek();

        return $d;
    }
}
