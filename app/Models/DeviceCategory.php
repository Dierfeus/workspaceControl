<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceCategory extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'is_required'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }
}
