<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticlePhoto extends Model
{
    protected $guarded = ['id'];

    public function article() { return $this->belongsTo(Article::class); }

    public function tooSmall(): bool { return max($this->width, $this->height) < 1500; }
}
