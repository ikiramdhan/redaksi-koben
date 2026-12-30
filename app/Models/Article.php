<?php

namespace App\Models;

use App\Support\Susunan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    public const STATUS = [
        'draf' => 'Draf', 'terkirim' => 'Terkirim', 'diperiksa' => 'Diperiksa', 'revisi' => 'Perlu revisi',
        'siap' => 'Siap layout', 'dilayout' => 'Dilayout', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak',
    ];

    public const DISETUJUI = ['siap', 'dilayout', 'selesai'];

    protected $guarded = ['id'];

    protected $casts = [
        'reserve' => 'boolean', 'late' => 'boolean', 'first_submitted_at' => 'datetime', 'submitted_at' => 'datetime',
        'approved_at' => 'datetime', 'content_changed_at' => 'datetime', 'downloaded_at' => 'datetime', 'news_at' => 'datetime', 'cut_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Permintaan potong gugur kalau naskahnya selesai, dikembalikan, disimpan, atau pindah halaman.
        static::saving(function (self $a) {
            if (! $a->cut_at) return;
            $pindah = $a->isDirty(['page', 'rubric_id']) && ! $a->isDirty('cut_at');
            if ($pindah || $a->reserve || ! in_array($a->status, ['siap', 'dilayout'], true)) $a->fill(['cut_at' => null, 'cut_by' => null]);
        });
    }

    public function user() { return $this->belongsTo(User::class); }
    public function rubric() { return $this->belongsTo(Rubric::class); }
    public function edition() { return $this->belongsTo(Edition::class); }
    public function cutter() { return $this->belongsTo(User::class, 'cut_by'); }
    public function editor() { return $this->belongsTo(User::class, 'editor_id'); }
    public function photos() { return $this->hasMany(ArticlePhoto::class)->orderBy('id'); }
    public function versions() { return $this->hasMany(ArticleVersion::class)->orderBy('id'); }
    public function events() { return $this->hasMany(ArticleEvent::class)->orderByDesc('id'); }

    public function statusText(): string { return self::STATUS[$this->status]; }

    public function editable(): bool { return in_array($this->status, ['draf', 'revisi'], true); }

    public function approved(): bool { return in_array($this->status, self::DISETUJUI, true); }

    public function needsLink(): bool { return $this->approved() && ! $this->news_url; }

    public function hasNewVersion(): bool
    {
        return $this->downloaded_at && $this->content_changed_at && $this->content_changed_at->gt($this->downloaded_at);
    }

    public function pageNo(): ?int { return $this->page ?: $this->rubric?->page_from; }

    public function positionText(): ?string { return $this->position ? Susunan::posisi($this->edition_id, $this->pageNo())[$this->position] ?? null : null; }

    /** Urutan pentingnya di halaman, mulai dari 1. Yang belum punya posisi paling akhir. */
    public function positionNo(): int
    {
        $i = array_search($this->position, array_keys(Susunan::posisi($this->edition_id, $this->pageNo())), true);

        return $i === false ? 99 : $i + 1;
    }

    /** Misalnya "halaman 5, HL". */
    public function placeText(): string { return 'halaman '.$this->pageNo().($this->position ? ', '.$this->positionText() : ''); }

    /** Naskah lain di edisi yang sama yang sudah punya posisi, dikelompokkan menurut halaman. */
    public static function terisi(?int $edisi, ?int $kecuali = null)
    {
        return self::with('rubric')->where('edition_id', $edisi)->whereNotNull('position')->where('reserve', false)
            ->whereNotIn('status', ['draf', 'ditolak'])->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))->get()
            ->groupBy(fn ($a) => $a->pageNo());
    }

    /** Menempati posisi. Kalau sudah terisi, naskah lama bertukar tempat atau menjadi belum punya posisi. */
    public function tempati(int $hal, ?string $posisi): ?Article
    {
        $nama = Susunan::posisi($this->edition_id, $hal);
        abort_if($posisi && ! isset($nama[$posisi]), 422, 'Posisi itu tidak ada di halaman '.$hal.'.');
        $asal = $this->pageNo() === $hal && ! $this->reserve ? $this->position : null;
        $lama = $posisi ? (self::terisi($this->edition_id, $this->id)[$hal] ?? collect())->firstWhere('position', $posisi) : null;
        abort_if($lama?->status === 'selesai', 422, 'Posisi '.($nama[$posisi] ?? '').' di halaman '.$hal.' sudah selesai dilayout.');
        if ($lama) {
            $lama->update(['position' => $asal]);
            $lama->log($asal ? 'Bertukar posisi ke '.$nama[$asal] : 'Posisinya dipakai naskah lain');
        }
        $this->update(['page' => $hal, 'position' => $posisi]);

        return $lama;
    }

    public function words(): int { return self::countWords($this->body); }

    public static function countWords(?string $s): int
    {
        return count(preg_split('/\s+/u', trim((string) $s), -1, PREG_SPLIT_NO_EMPTY));
    }

    /** Naskah asli terakhir dari kontributor. */
    public function original(): ?ArticleVersion { return $this->versions->where('kind', 'kirim')->last(); }

    public function log(string $text, ?string $note = null): void
    {
        $this->events()->create(['user_id' => auth()->id(), 'text' => $text, 'note' => $note]);
    }

    /** Naskah yang dihitung pada bulan itu: dihitung dari kiriman pertama, tanpa yang ditolak. */
    public function scopeCounted(Builder $q, string $month): Builder
    {
        $a = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();

        return $q->where('status', '!=', 'ditolak')->where('first_submitted_at', '>=', $a)->where('first_submitted_at', '<', $a->copy()->addMonth());
    }
}
