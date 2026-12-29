<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rubric extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean'];

    public function users() { return $this->belongsToMany(User::class); }

    public function pages(): string { return $this->page_from == $this->page_to ? (string) $this->page_from : $this->page_from.'–'.$this->page_to; }
}
