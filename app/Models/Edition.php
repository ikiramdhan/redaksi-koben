<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Edition extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['deadline' => 'datetime', 'published_on' => 'date', 'finished_at' => 'datetime'];

    public function pages() { return $this->hasMany(EditionPage::class); }
    public function articles() { return $this->hasMany(Article::class); }

    /** Edisi yang sedang terbuka. Selalu paling banyak satu. */
    public static function current(): ?self
    {
        return static::where('status', 'terbuka')->orderBy('number')->first();
    }

    public function weekNumber(): int { return $this->week ?: (int) ceil($this->deadline->day / 7); }

    public function weekText(): string { return 'Pekan '.$this->weekNumber().' '.$this->deadline->translatedFormat('F'); }

    /** "besok, Rabu 17.00" */
    public function deadlineText(): string
    {
        $d = (int) now()->startOfDay()->diffInDays($this->deadline->copy()->startOfDay(), false);
        $jam = $this->deadline->translatedFormat('l H.i');

        return match (true) {
            $d === 0 => 'hari ini, '.$jam,
            $d === 1 => 'besok, '.$jam,
            default => $this->deadline->translatedFormat('l, j F, H.i'),
        };
    }
}
