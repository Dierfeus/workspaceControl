<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Round extends Model
{
    /** Статус => [подпись, цвет Bootstrap]. */
    public const STATUSES = [
        'planned' => ['Запланирован', 'secondary'],
        'in_progress' => ['Идёт', 'warning'],
        'completed' => ['Завершён', 'success'],
        'cancelled' => ['Отменён', 'dark'],
    ];

    protected $fillable = ['technician_id', 'date', 'comment', 'status', 'started_at', 'finished_at', 'created_by'];

    protected function casts(): array
    {
        return ['date' => 'date', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'round_rooms');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(WorkplaceCheck::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(RoundEvent::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['planned', 'in_progress'], true);
    }

    public function log(string $event, ?User $by): void
    {
        $this->events()->create(['user_id' => $by?->id, 'event' => $event]);
    }

    /**
     * Добавляет к обходам счетчики (несколькими запросами на всю коллекцию):
     * workplaces_total, checked_total, open_problems, new_problems.
     */
    public static function attachStats(Collection $rounds): Collection
    {
        $rounds->loadMissing('rooms');

        $roomIds = $rounds->pluck('rooms')->flatten()->pluck('id')->unique()->values();

        $workplaces = Workplace::whereIn('room_id', $roomIds)
            ->selectRaw('room_id, count(*) as c')->groupBy('room_id')->pluck('c', 'room_id');

        $problems = Problem::open()
            ->join('workplaces', 'workplaces.id', '=', 'problems.workplace_id')
            ->whereIn('workplaces.room_id', $roomIds)
            ->selectRaw('workplaces.room_id as room_id, problems.status as st, count(*) as c')
            ->groupBy('workplaces.room_id', 'problems.status')
            ->get();

        $checks = WorkplaceCheck::whereIn('round_id', $rounds->pluck('id'))
            ->selectRaw('round_id, count(*) as c')->groupBy('round_id')->pluck('c', 'round_id');

        foreach ($rounds as $round) {
            $ids = $round->rooms->pluck('id')->all();
            $inRooms = $problems->whereIn('room_id', $ids);

            $round->workplaces_total = (int) collect($ids)->sum(fn ($id) => $workplaces[$id] ?? 0);
            $round->checked_total = (int) ($checks[$round->id] ?? 0);
            $round->open_problems = (int) $inRooms->sum('c');
            $round->new_problems = (int) $inRooms->where('st', 'new')->sum('c');
        }

        return $rounds;
    }
}
