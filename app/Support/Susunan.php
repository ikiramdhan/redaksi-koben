<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Jumlah tiap posisi di satu halaman, diatur admin. Posisi pertama memakai nama jenisnya ("kiri"),
 * berikutnya diberi angka ("kiri2"), supaya naskah tetap di tempatnya saat jumlahnya berubah.
 */
class Susunan
{
    /** jenis => [nama, paling banyak] */
    public const JENIS = ['hl' => ['HL', 1], 'second' => ['Second HL', 2], 'kiri' => ['Kiri', 4], 'kanan' => ['Kanan', 4], 'bawah' => ['Bawah', 4]];

    public const BAWAAN = ['hl' => 1, 'second' => 1, 'kiri' => 1, 'kanan' => 1, 'bawah' => 1];

    private static ?array $isi = null;

    private static ?array $nomor = null;

    public static function lupa(): void { self::$isi = self::$nomor = null; }

    /** @return array<string, int> jenis => jumlah */
    public static function jumlah(?int $edisi, ?int $hal): array
    {
        self::$nomor ??= DB::table('editions')->pluck('number', 'id')->all();
        if ($edisi && ! isset(self::$nomor[$edisi])) self::$nomor = DB::table('editions')->pluck('number', 'id')->all();
        self::$isi ??= DB::table('page_layouts')->join('editions', 'editions.id', '=', 'edition_id')->orderByDesc('number')
            ->get(['page', 'number', 'slots'])->groupBy('page')->all();
        $n = self::$nomor[$edisi] ?? PHP_INT_MAX;
        $s = collect(self::$isi[$hal] ?? [])->first(fn ($x) => $x->number <= $n);

        return $s ? array_merge(array_fill_keys(array_keys(self::JENIS), 0), json_decode($s->slots, true)) : self::BAWAAN;
    }

    /** @return array<string, string> kunci posisi => nama, berurutan dari yang paling penting */
    public static function posisi(?int $edisi, ?int $hal): array { return self::nama(self::jumlah($edisi, $hal)); }

    public static function nama(array $jumlah): array
    {
        $o = [];
        foreach (self::JENIS as $k => [$nama]) {
            $n = $jumlah[$k] ?? 0;
            for ($i = 1; $i <= $n; $i++) $o[$k.($i > 1 ? $i : '')] = $nama.($n > 1 ? ' '.$i : '');
        }

        return $o;
    }

    public static function simpan(int $edisi, int $hal, array $jumlah): void
    {
        DB::table('page_layouts')->updateOrInsert(['edition_id' => $edisi, 'page' => $hal], ['slots' => json_encode($jumlah), 'created_at' => now(), 'updated_at' => now()]);
        self::$isi = null;
    }
}
