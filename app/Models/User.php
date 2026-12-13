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

    /** Все техники по имени. */
    public static function technicians()
    {
        return self::whereHas('role', fn ($query) => $query->where('code', 'technician'))->orderBy('name')->get();
    }
}
