<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Edition;
use App\Models\User;
use Illuminate\Support\Collection;

/** Pengingat deadline: dua hari sebelum (Jumat kalau jatuh di akhir pekan), sehari sebelum, pagi hari-H, dan daftar ke admin saat deadline. */
class Pengingat
{
    public static function belumKirim(Edition $e): Collection
    {
        $sudah = Article::where('edition_id', $e->id)->whereNotIn('status', ['ditolak', 'draf'])->pluck('user_id')->unique();

        return User::withRole('kontributor')->reject(fn ($u) => $sudah->contains($u->id))->values();
    }

    /** Naskah yang belum beres: draf berisi dan yang diminta revisi. */
    public static function belumBeres(User $u): int
    {
        return $u->articles()->where(fn ($q) => $q->where('status', 'revisi')->orWhere(fn ($w) => $w->where('status', 'draf')->where('title', '!=', '')))->count();
    }

    public static function jalankan(): array
    {
        if (! $e = Edition::current()) return [];
        $hari = $e->deadline->copy()->startOfDay();
        $awal = $hari->copy()->subDays(2);
        if ($awal->isWeekend()) $awal = $awal->previous('Friday');
        $jadwal = [
            'h2' => $awal->setTimeFromTimeString(Setelan::get('ingat_h2')),
            'h1' => $hari->copy()->subDay()->setTimeFromTimeString(Setelan::get('ingat_h1')),
            'h0' => $hari->copy()->setTimeFromTimeString(Setelan::get('ingat_h0')),
            'tutup' => $e->deadline->copy(),
        ];
        $jalan = [];
        foreach ($jadwal as $k => $t) {
            $tanda = "ingat:{$e->number}:{$t->toDateString()}:$k";
            // Lewat dari 3 jam dianggap basi, misalnya saat server sempat mati.
            if (now()->lt($t) || now()->gt($t->copy()->addHours(3)) || Setelan::get($tanda)) continue;
            Setelan::set($tanda, now()->toDateTimeString());
            self::kirim($k, $e);
            $jalan[] = $k;
        }

        return $jalan;
    }

    private static function kirim(string $k, Edition $e): void
    {
        $jam = $e->deadline->format('H.i');
        $belum = self::belumKirim($e);
        if ($k === 'tutup') {
            if ($belum->isEmpty()) return;
            foreach (['admin', 'editor'] as $p) Notify::peran($p, 'Deadline Edisi '.$e->number.' lewat', 'Belum mengirim: '.$belum->pluck('name')->implode(', ').'.', $p === 'admin' ? '/admin' : '/editor');

            return;
        }
        foreach (User::withRole('kontributor') as $u) {
            $n = self::belumBeres($u);
            if ($k === 'h2') {
                Notify::kirim($u, 'Deadline Koben hari '.$e->deadline->translatedFormat('l'), "Naskah ditutup pukul $jam. Yuk, kirim naskah dan foto yang sudah siap.", '/naskah');
            } elseif ($n > 0 || $belum->contains('id', $u->id)) {
                $sisa = $n > 0 ? "Masih ada $n naskah yang belum selesai." : 'Kamu belum mengirim naskah untuk edisi ini.';
                Notify::kirim($u, $k === 'h1' ? 'Besok deadline Koben' : 'Hari ini deadline Koben', "Naskah ditutup pukul $jam. $sisa", '/naskah');
            }
        }
    }
}
