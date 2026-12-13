<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Problem extends Model
{
    public const STATUSES = [
        'new' => 'Новая',
        'assigned' => 'Назначена технику',
        'in_progress' => 'В работе',
        'waiting' => 'Ожидает запчастей / решения',
        'resolved' => 'Решена',
        'closed' => 'Закрыта',
    ];

    /** Нерешённые заявки. */
    public const OPEN = ['new', 'assigned', 'in_progress', 'waiting'];

    /** Статусы, которые может ставить техник. */
    public const TECHNICIAN_STATUSES = ['in_progress', 'waiting', 'resolved'];

    protected $fillable = ['workplace_id', 'device_id', 'author_id', 'technician_id', 'round_id', 'description', 'status', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function workplace()
    {
        return $this->belongsTo(Workplace::class);
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function comments()
    {
        return $this->hasMany(ProblemComment::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(ProblemStatusHistory::class);
    }

    public function statusName(): string
    {
        return self::STATUSES[$this->status];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN);
    }

    /** Статусы, которые пользователь вправе выставить. */
    public static function allowedStatuses(User $user): array
    {
        return $user->isEngineer() ? array_keys(self::STATUSES) : self::TECHNICIAN_STATUSES;
    }

    /** Менять заявку может инженер, а техник — свою или свободную. */
    public function canBeHandledBy(User $user): bool
    {
        return $user->isEngineer() || $this->technician_id === null || $this->technician_id === $user->id;
    }

    /** Меняет статус и пишет строку в историю. */
    public function changeStatus(string $to, ?string $note = null): void
    {
        $from = $this->status;

        $this->status = $to;
        $this->resolved_at = in_array($to, ['resolved', 'closed']) ? ($this->resolved_at ?? now()) : null;
        $this->save();

        $this->statusHistories()->create([
            'user_id' => auth()->id(), 'from_status' => $from, 'to_status' => $to, 'note' => $note,
        ]);
    }
}
