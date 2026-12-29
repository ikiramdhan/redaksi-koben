<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['lat' => 'float', 'lng' => 'float', 'for_all' => 'boolean', 'active' => 'boolean'];

    public function users() { return $this->belongsToMany(User::class); }
}
