<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\Location;
use App\Models\User;
use Carbon\CarbonImmutable;

class Kehadiran
{
    public const NAMA = ['hadir' => 'Hadir', 'izin' => 'Izin', 'menunggu' => 'Menunggu', 'alpha' => 'Alpha', 'libur' => 'Libur', 'belum' => 'Belum absen', 'nanti' => ''];

    /**
     * Status tiap hari dalam satu bulan. Alpha dihitung dari data, jadi berlaku
     * tepat saat hari berganti tanpa menunggu tugas malam.
     *
     * @return array<string, array{status:string, wajib:bool, absen:?Attendance}>
     */
    public static function bulan(User $u, string $month): array
    {
        $a = CarbonImmutable::parse($month.'-01');
        $b = $a->endOfMonth();
        $hariIni = today()->toDateString();
        $absen = Attendance::where('user_id', $u->id)->whereBetween('date', [$a->toDateString(), $b->toDateString()])->get()->keyBy(fn ($x) => $x->date->toDateString());
        $libur = Holiday::whereBetween('date', [$a->toDateString(), $b->toDateString()])->get()->map(fn ($x) => $x->date->toDateString())->all();
        $izin = Leave::where('user_id', $u->id)->where('status', '!=', 'ditolak')->where('from', '<=', $b->toDateString())->where('to', '>=', $a->toDateString())->get();

        $out = [];
        for ($d = $a; $d <= $b; $d = $d->addDay()) {
            $k = $d->toDateString();
            $wajib = in_array($d->dayOfWeekIso, array_map('intval', $u->work_days ?? []), true) && ! in_array($k, $libur, true) && $d >= $u->start_date->startOfDay();
            $r = $absen[$k] ?? null;
            $cuti = $izin->filter(fn ($l) => $l->from->toDateString() <= $k && $l->to->toDateString() >= $k);
            $status = match (true) {
                $r && in_array($r->status, ['hadir', 'izin', 'alpha'], true) => $r->status,
                ! $wajib => 'libur',
                $cuti->contains('status', 'disetujui') => 'izin',
                $cuti->contains('status', 'menunggu') => 'menunggu',
                $k < $hariIni => 'alpha',
                $k === $hariIni => 'belum',
                default => 'nanti',
            };
            $out[$k] = ['status' => $status, 'wajib' => $wajib, 'absen' => $r];
        }

        return $out;
    }

    public static function hariIni(User $u): string
    {
        return self::bulan($u, now()->format('Y-m'))[today()->toDateString()]['status'];
    }

    /** Ringkasan untuk nilai. Hanya hari wajib yang sudah lewat, ditambah hari ini jika sudah absen. */
    public static function ringkas(User $u, string $month): array
    {
        $n = ['hadir' => 0, 'izin' => 0, 'menunggu' => 0, 'alpha' => 0, 'tambahan' => 0];
        foreach (self::bulan($u, $month) as $k => $h) {
            if ($k > today()->toDateString()) break;
            if (! $h['wajib']) {
                if ($h['status'] === 'hadir') $n['tambahan']++;
            } elseif (isset($n[$h['status']])) {
                $n[$h['status']]++;
            }
        }
        $n['wajib'] = $n['hadir'] + $n['izin'] + $n['menunggu'] + $n['alpha'];
        $n['dihitung'] = $n['hadir'] + $n['alpha'];

        return $n;
    }

    /** Jarak dua koordinat dalam meter (haversine). */
    public static function jarak(float $a, float $b, float $c, float $d): float
    {
        $x = sin(deg2rad($c - $a) / 2) ** 2 + cos(deg2rad($a)) * cos(deg2rad($c)) * sin(deg2rad($d - $b) / 2) ** 2;

        return 2 * 6371000 * asin(min(1, sqrt($x)));
    }

    /** Titik absen yang boleh dipakai akun ini. */
    public static function titik(User $u)
    {
        return Location::where('active', true)->where(fn ($q) => $q->where('for_all', true)->orWhereHas('users', fn ($w) => $w->whereKey($u->id)))->orderBy('name')->get();
    }
}
