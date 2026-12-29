<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['from' => 'date', 'to' => 'date', 'decided_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    public function range(): string
    {
        return $this->from->equalTo($this->to) ? $this->from->translatedFormat('j F Y')
            : $this->from->translatedFormat('j F').' – '.$this->to->translatedFormat('j F Y');
    }
}
