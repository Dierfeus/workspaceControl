<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkplaceCheck extends Model
{
    protected $fillable = ['round_id', 'workplace_id', 'user_id', 'result', 'comment', 'checked_at'];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }
}
