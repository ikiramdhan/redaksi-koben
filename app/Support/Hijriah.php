<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Bulan Hijriah untuk kepala koran. Admin bisa menggeser beberapa hari di Pengaturan. */
class Hijriah
{
    private const BULAN = ['Muharam', 'Safar', 'Rabiulawal', 'Rabiulakhir', 'Jumadilawal', 'Jumadilakhir', 'Rajab', 'Syakban', 'Ramadan', 'Syawal', 'Zulkaidah', 'Zulhijah'];

    /** @return array{0:int,1:int,2:int} [tahun, bulan, tanggal] memakai kalender tabular */
    public static function hitung(CarbonInterface $t): array
    {
        $jd = intdiv($t->getTimestamp() + $t->getOffset(), 86400) + 2440588;
        $l = $jd - 1948440 + 10632;
        $n = intdiv($l - 1, 10631);
        $l = $l - 10631 * $n + 354;
        $j = intdiv(10985 - $l, 5316) * intdiv(50 * $l, 17719) + intdiv($l, 5670) * intdiv(43 * $l, 15238);
        $l = $l - intdiv(30 - $j, 15) * intdiv(17719 * $j, 50) - intdiv($j, 16) * intdiv(15238 * $j, 43) + 29;
        $m = intdiv(24 * $l, 709);

        return [30 * $n + $j - 30, $m, $l - intdiv(709 * $m, 24)];
    }

    public static function teks(CarbonInterface $t): string
    {
        [$y, $m] = self::hitung($t->copy()->addDays((int) Setelan::get('geser_hijriah')));

        return self::BULAN[$m - 1].' '.$y.' H';
    }

    public static function romawi(int $n): string
    {
        $s = '';
        foreach (['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1] as $r => $v) {
            while ($n >= $v) { $s .= $r; $n -= $v; }
        }

        return $s;
    }
}
