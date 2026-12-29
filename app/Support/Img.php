<?php

namespace App\Support;

class Img
{
    /** Simpan ulang gambar sebagai JPEG dengan sisi terpanjang tertentu. Mengembalikan isi berkas atau null. */
    public static function kecilkan(string $path, int $maks, int $mutu = 82): ?string
    {
        $info = @getimagesize($path);
        if (! $info || $info[0] * $info[1] > 60_000_000) return null;
        @ini_set('memory_limit', '512M');
        $g = match ($info[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($path), IMAGETYPE_PNG => @imagecreatefrompng($path), default => false };
        if (! $g) return null;
        $putar = $info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $sudut = [3 => 180, 6 => -90, 8 => 90][$putar] ?? 0;
        if ($sudut) $g = imagerotate($g, $sudut, 0);
        $w = imagesx($g); $h = imagesy($g);
        $s = min(1, $maks / max($w, $h));
        $o = imagecreatetruecolor(max(1, (int) round($w * $s)), max(1, (int) round($h * $s)));
        imagefill($o, 0, 0, imagecolorallocate($o, 255, 255, 255));
        imagecopyresampled($o, $g, 0, 0, 0, 0, imagesx($o), imagesy($o), $w, $h);
        ob_start();
        imagejpeg($o, null, $mutu);

        return ob_get_clean();
    }
}
