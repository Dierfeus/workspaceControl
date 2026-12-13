<?php

namespace App\Models;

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

    /** Заявки, доступные пользователю по его роли. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role->code) {
            'engineer' => $query,
            // Техник видит свои заявки (автор или исполнитель) и свободные.
            'technician' => $query->where(fn ($q) => $q
                ->where('author_id', $user->id)
                ->orWhere('technician_id', $user->id)
                ->orWhereNull('technician_id')),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** Число на вкладке «Заявки»: у инженера новые, у техника его нерешённые. */
    public static function badge(User $user): int
    {
        return match ($user->getRelationValue('role')?->code) {
            'engineer' => self::where('status', 'new')->count(),
            default => self::where('technician_id', $user->id)->open()->count(),
        };
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** Статусы, которые пользователь может выставить. */
    public static function allowedStatuses(User $user): array
    {
        return match ($user->role->code) {
            'engineer' => array_keys(self::STATUSES),
            'technician' => self::TECHNICIAN_STATUSES,
            default => [],
        };
    }

    /** Может ли пользователь менять статус этой заявки. */
    public function canBeHandledBy(User $user): bool
    {
        return match ($user->role->code) {
            'engineer' => true,
            'technician' => $this->technician_id === $user->id
                || $this->author_id === $user->id
                || $this->technician_id === null,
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
