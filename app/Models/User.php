<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    // role_id не входит в fillable: роль выставляет только инженер через форму пользователей.
    protected $fillable = ['name', 'login', 'password'];

    // Новый пользователь по умолчанию — инженер (id = 1), как и в базе.
    protected $attributes = ['role_id' => 1];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole(string ...$codes): bool
    {
        return in_array($this->role?->code, $codes, true);
    }

    /** Пользователи с ролью: User::role('technician')->get() */
    public function scopeRole(Builder $query, string $code): Builder
    {
        return $query->whereHas('role', fn ($q) => $q->where('code', $code));
    }
}
