<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'login', 'password'];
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
        return in_array($this->getRelationValue('role')?->code, $codes, true);
    }

    /** Пользователи с ролью: User::role('technician')->get() */
    #[Scope]
    protected function withRole(Builder $query, string ...$codes): void
    {
        $query->whereHas('role', fn($q) => $q->whereIn('code', $codes));
    }
}