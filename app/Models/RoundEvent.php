<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoundEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['round_id', 'user_id', 'event'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
