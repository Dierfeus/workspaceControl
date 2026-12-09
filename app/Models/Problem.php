<?php

namespace App\Models;

use App\Support\Access;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Problem extends Model
{
    /** Статус => [подпись, цвет Bootstrap]. */
    public const STATUSES = [
        'new' => ['Новая', 'danger'],
        'assigned' => ['Назначена технику', 'primary'],
        'in_progress' => ['В работе', 'warning'],
        'waiting' => ['Ожидает запчастей / решения', 'purple'],
        'resolved' => ['Решена', 'success'],
        'closed' => ['Закрыта', 'secondary'],
    ];

    public const OPEN = ['new', 'assigned', 'in_progress', 'waiting'];

    /** Статусы, которые может ставить техник. */
    public const TECHNICIAN_STATUSES = ['in_progress', 'waiting', 'resolved'];

    protected $fillable = [
        'workplace_id', 'device_id', 'author_id', 'technician_id', 'round_id',
        'description', 'status', 'source',
    ];

    protected function casts(): array
    {
        return [
            'status_changed_at' => 'datetime',
            'author_seen_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function workplace(): BelongsTo
    {
        return $this->belongsTo(Workplace::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProblemComment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ProblemStatusHistory::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('problems.status', self::OPEN);
    }

    /** Заявки, где статус изменился после последнего просмотра автором. */
    public function scopeUnseenByAuthor(Builder $query): Builder
    {
        return $query->whereNotNull('status_changed_at')
            ->where(fn ($q) => $q->whereNull('author_seen_at')
                ->orWhereColumn('status_changed_at', '>', 'author_seen_at'));
    }

    /** Заявки, доступные пользователю по его роли. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (Access::role($user)) {
            Access::ENGINEER => $query,
            Access::TECHNICIAN => $query->where(fn ($q) => $q
                ->where('technician_id', $user->id)
                ->orWhere(fn ($q) => $q->whereNull('technician_id')
                    ->whereIn('workplace_id', Workplace::whereIn('room_id', Access::rooms($user)->select('id'))->select('id')))),
            default => $query->where('author_id', $user->id),
        };
    }

    public function hasUnseenUpdate(): bool
    {
        return $this->status_changed_at !== null
            && ($this->author_seen_at === null || $this->status_changed_at->gt($this->author_seen_at));
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** Статусы, которые пользователь может выставить. */
    public static function allowedStatuses(User $user): array
    {
        return match (Access::role($user)) {
            Access::ENGINEER => array_keys(self::STATUSES),
            Access::TECHNICIAN => self::TECHNICIAN_STATUSES,
            default => [],
        };
    }

    /** Может ли пользователь менять статус этой заявки. */
    public function canBeHandledBy(User $user): bool
    {
        return match (Access::role($user)) {
            Access::ENGINEER => true,
            Access::TECHNICIAN => $this->technician_id === $user->id
                || ($this->technician_id === null && Access::canSeeRoom($user, $this->workplace->room_id)),
            default => false,
        };
    }

    public function changeStatus(string $to, ?User $by, ?string $note = null): void
    {
        $from = $this->status;

        $this->status = $to;
        $this->status_changed_at = now();
        $this->resolved_at = in_array($to, ['resolved', 'closed'], true) ? ($this->resolved_at ?? now()) : null;
        $this->save();

        $this->statusHistories()->create([
            'user_id' => $by?->id, 'from_status' => $from, 'to_status' => $to, 'note' => $note,
        ]);
    }

    /** Назначает (или снимает) техника. Новая заявка при назначении получает статус «Назначена технику». */
    public function assign(?User $technician, User $by): void
    {
        $this->technician_id = $technician?->id;
        $this->save();

        if ($technician && $this->status === 'new') {
            $this->changeStatus('assigned', $by, "Назначен техник: {$technician->name}");
        } elseif (! $technician && $this->status === 'assigned') {
            $this->changeStatus('new', $by, 'Техник снят с заявки');
        } else {
            $this->statusHistories()->create([
                'user_id' => $by->id, 'from_status' => $this->status, 'to_status' => $this->status,
                'note' => $technician ? "Переназначена технику: {$technician->name}" : 'Техник снят с заявки',
            ]);
        }
    }
}
