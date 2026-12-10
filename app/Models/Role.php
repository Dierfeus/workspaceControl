<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name'];

    public static function idOf(string $code): ?int
    {
        return static::where('code', $code)->value('id');
    }
}
