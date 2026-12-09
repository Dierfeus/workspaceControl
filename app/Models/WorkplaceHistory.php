<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkplaceHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'workplace_id', 'workplace_title', 'user_id', 'type',
        'description', 'old_values', 'new_values',
    ];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(Workplace $workplace, string $type, string $description, array $old = [], array $new = []): void
    {
        self::create([
            'workplace_id' => $workplace->id,
            'workplace_title' => $workplace->title(),
            'user_id' => auth()->id(),
            'type' => $type,
            'description' => $description,
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
        ]);
    }

    /**
     * Записывает изменения модели (вызывается из события updated).
     * $fields: поле => [тип записи, подпись].
     * Изменения одного типа объединяются в одну запись.
     */
    public static function recordChanges(Workplace $workplace, Model $model, array $fields, string $heading = ''): void
    {
        $groups = [];

        foreach ($fields as $field => [$type, $label]) {
            if (! $model->wasChanged($field)) {
                continue;
            }

            $old = self::text($model->getOriginal($field));
            $new = self::text($model->getAttribute($field));

            $groups[$type]['lines'][] = "{$label}: {$old} → {$new}";
            $groups[$type]['old'][$field] = $old;
            $groups[$type]['new'][$field] = $new;
        }

        foreach ($groups as $type => $group) {
            $lines = $heading === '' ? $group['lines'] : [$heading, ...$group['lines']];

            self::record($workplace, $type, implode("\n", $lines), $group['old'], $group['new']);
        }
    }

    public static function text(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('d.m.Y');
        }

        if (is_array($value)) {
            $value = implode('; ', array_map(fn ($key, $item) => "{$key}: {$item}", array_keys($value), $value));
        }

        return $value === null || $value === '' ? '—' : (string) $value;
    }
}
