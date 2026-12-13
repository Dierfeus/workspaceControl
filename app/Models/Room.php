<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['name'];

    public function workplaces()
    {
        return $this->hasMany(Workplace::class);
    }

    public function rounds()
    {
        return $this->belongsToMany(Round::class, 'round_rooms');
    }

    public function problems()
    {
        return $this->hasManyThrough(Problem::class, Workplace::class);
    }
}
