<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkplaceHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['workplace_id', 'workplace_title', 'user_id', 'type', 'description'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Добавляет запись в историю рабочего места. */
    public static function add(Workplace $workplace, string $type, string $description): void
    {
        self::create([
            'workplace_id' => $workplace->id,
            'workplace_title' => $workplace->room->name . ' — ' . $workplace->name,
            'user_id' => auth()->id(),
            'type' => $type,
            'description' => $description,
        ]);
    }

    /**
     * Строки «Поле: было → стало» для изменённых полей модели.
     * Вызывать после fill() и до save().
     */
    public static function changes($model, array $labels): string
    {
        $lines = [];

        foreach ($labels as $field => $label) {
            if ($model->isDirty($field)) {
                $lines[] = $label . ': ' . self::show($model->getOriginal($field)) . ' → ' . self::show($model->$field);
            }
        }

        return implode("\n", $lines);
    }

    private static function show($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d.m.Y');
        }

        return $value === null || $value === '' ? '—' : (string) $value;
    }
}
