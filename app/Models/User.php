<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'login', 'password', 'role_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function isEngineer(): bool
    {
        return $this->role->code === 'engineer';
    }

    public function isTechnician(): bool
    {
        return $this->role->code === 'technician';
    }

    /** Все техники по порядку добавления (от этого порядка зависит график обходов). */
    public static function technicians()
    {
        return self::whereHas('role', fn ($query) => $query->where('code', 'technician'))->orderBy('id')->get();
    }

    /** Сегодня обход у этого техника. */
    public function isOnDutyToday(): bool
    {
        return Round::dutyTechnician(today())?->id === $this->id;
    }
}
