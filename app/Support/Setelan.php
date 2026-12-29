<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Pengaturan yang bisa diubah admin. Nilai di sini adalah bawaannya. */
class Setelan
{
    public const BAWAAN = [
        'bobot_naskah' => 50, 'bobot_link' => 20, 'bobot_hadir' => 30,
        'jam_deadline' => '17:00', 'ingat_h2' => '09:00', 'ingat_h1' => '09:00', 'ingat_h0' => '08:00',
        'geser_hijriah' => 0, 'alamat_epaper' => 'e-paper.tangerangkota.go.id',
    ];

    private static ?array $isi = null;

    public static function get(string $k, mixed $lain = null): mixed
    {
        self::$isi ??= DB::table('settings')->pluck('value', 'key')->all();

        return self::$isi[$k] ?? self::BAWAAN[$k] ?? $lain;
    }

    public static function set(string $k, mixed $v): void
    {
        DB::table('settings')->updateOrInsert(['key' => $k], ['value' => $v]);
        self::$isi = null;
    }

    public static function lupa(): void { self::$isi = null; }
}
