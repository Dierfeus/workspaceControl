<?php

namespace App\Models;

use Carbon\Carbon;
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

    /**
     * Техник, чей обход в этот день. Если обход уже есть — его техник,
     * иначе по кругу: понедельник — первый техник, вторник — второй и так далее.
     */
    public static function dutyTechnician(Carbon $date): ?User
    {
        $round = self::with('technician')->whereDate('date', $date)->where('status', '!=', 'cancelled')->first();
        if ($round) {
            return $round->technician;
        }

        $technicians = User::technicians();

        return $technicians->isEmpty() ? null : $technicians[($date->dayOfWeekIso - 1) % $technicians->count()];
    }

    /** Создаёт обходы текущей недели (пн–пт), которых ещё нет: все аудитории, техники по кругу. */
    public static function createWeek(): void
    {
        $technicians = User::technicians();
        $rooms = Room::pluck('id');
        if ($technicians->isEmpty() || $rooms->isEmpty()) {
            return;
        }

        $monday = today()->startOfWeek();

        for ($day = 0; $day < 5; $day++) {
            $date = $monday->copy()->addDays($day);
            if (self::whereDate('date', $date)->exists()) {
                continue;
            }

            $technician = $technicians[$day % $technicians->count()];
            $round = self::create(['technician_id' => $technician->id, 'date' => $date]);
            $round->rooms()->sync($rooms);
            $round->events()->create(['event' => 'Обход назначен автоматически: ' . $technician->name . '.']);
        }
    }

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
