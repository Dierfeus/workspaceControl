<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoundEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['round_id', 'user_id', 'event'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
