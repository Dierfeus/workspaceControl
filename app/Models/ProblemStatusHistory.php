<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProblemStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['problem_id', 'user_id', 'from_status', 'to_status', 'note'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
