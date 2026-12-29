<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditionPage extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['finished_at' => 'datetime'];
}
