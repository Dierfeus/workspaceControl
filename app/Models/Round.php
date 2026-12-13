<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Round extends Model
{
    public const STATUSES = [
        'planned' => 'Запланирован',
        'in_progress' => 'Идёт',
        'completed' => 'Завершён',
        'cancelled' => 'Отменён',
    ];

    protected $fillable = ['technician_id', 'date', 'comment', 'status', 'started_at', 'finished_at', 'created_by'];

    protected function casts(): array
    {
        return ['date' => 'date', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'round_rooms');
    }

    public function checks()
    {
        return $this->hasMany(WorkplaceCheck::class);
    }

    public function events()
    {
        return $this->hasMany(RoundEvent::class);
    }

    public function statusName(): string
    {
        return self::STATUSES[$this->status];
    }

    /** Обход можно менять, пока он не завершён и не отменён. */
    public function isEditable(): bool
    {
        return in_array($this->status, ['planned', 'in_progress']);
    }

    /** Записывает событие в журнал обхода. */
    public function log(string $text): void
    {
        $this->events()->create(['user_id' => auth()->id(), 'event' => $text]);
    }

    /** Сколько рабочих мест в аудиториях обхода. */
    public function total(): int
    {
        return Workplace::whereIn('room_id', $this->rooms->pluck('id'))->count();
    }

    /** Сколько рабочих мест уже отмечено. */
    public function checked(): int
    {
        return $this->checks()->count();
    }

    /** Нерешённые заявки в аудиториях обхода. */
    public function openProblems()
    {
        return Problem::whereIn('status', Problem::OPEN)
            ->whereIn('workplace_id', Workplace::whereIn('room_id', $this->rooms->pluck('id'))->pluck('id'));
    }

    /** Названия аудиторий через запятую. */
    public function roomNames(): string
    {
        return $this->rooms->pluck('name')->sortBy(fn ($name) => $name, SORT_NATURAL)->implode(', ');
    }
}
