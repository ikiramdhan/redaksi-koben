<?php

namespace App\Support;

use App\Models\Article;
use App\Models\MonthlyScore;
use App\Models\User;

class Performa
{
    /** Rumus murni, supaya mudah diuji. Komponen null dilewati dan bobotnya dibagi ke yang lain. */
    public static function nilai(?float $naskah, ?float $link, ?float $hadir, array $bobot): ?float
    {
        $jumlah = 0; $total = 0;
        foreach ([[$naskah, $bobot[0]], [$link, $bobot[1]], [$hadir, $bobot[2]]] as [$n, $b]) {
            if ($n === null) continue;
            $jumlah += $n * $b; $total += $b;
        }

        return $total > 0 ? round($jumlah / $total, 1) : null;
    }

    public static function kategori(?float $n): string
    {
        return match (true) {
            $n === null => 'Belum ada nilai',
            $n >= 90 => 'Sangat baik',
            $n >= 75 => 'Baik',
            $n >= 60 => 'Cukup',
            default => 'Kurang',
        };
    }

    public static function hitung(User $u, string $month): array
    {
        if ($s = MonthlyScore::where('user_id', $u->id)->where('month', $month)->first()) {
            return $s->data + ['terkunci' => true, 'sementara' => false];
        }
        $t = $u->target($month);
        $dasar = fn () => Article::where('user_id', $u->id)->counted($month);
        $naskah = $dasar()->count();
        $setuju = $dasar()->whereIn('status', Article::DISETUJUI)->count();
        $tayang = $dasar()->whereIn('status', Article::DISETUJUI)->whereNotNull('news_url')->count();
        $h = Kehadiran::ringkas($u, $month);
        $bobot = [(int) Setelan::get('bobot_naskah'), (int) Setelan::get('bobot_link'), (int) Setelan::get('bobot_hadir')];

        $nn = $t->amount > 0 ? min(100, $naskah / $t->amount * 100) : null;
        $nl = $setuju > 0 ? $tayang / $setuju * 100 : null;
        $nh = $h['dihitung'] > 0 ? $h['hadir'] / $h['dihitung'] * 100 : null;
        $nilai = self::nilai($nn, $nl, $nh, $bobot);

        return [
            'naskah' => $naskah, 'target' => $t->amount, 'cadangan' => $t->reserve, 'setuju' => $setuju, 'tayang' => $tayang,
            'hadir' => $h, 'bobot' => $bobot,
            'n_naskah' => $nn === null ? null : round($nn, 1), 'n_link' => $nl === null ? null : round($nl, 1), 'n_hadir' => $nh === null ? null : round($nh, 1),
            'nilai' => $nilai, 'kategori' => self::kategori($nilai),
            'terkunci' => false, 'sementara' => $month >= now()->format('Y-m'),
        ];
    }

    public static function angka(?float $n): string { return $n === null ? '–' : rtrim(rtrim(number_format($n, 1, ',', '.'), '0'), ','); }
}
