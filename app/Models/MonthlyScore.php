<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyScore extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'locked_at' => 'datetime'];
}
