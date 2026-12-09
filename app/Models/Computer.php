<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Computer extends Model
{
    /** Поля, редактируемые в форме, и их подписи. */
    public const FIELDS = [
        'name' => 'Имя компьютера',
        'inventory_number' => 'Инвентарный номер',
        'manufacturer' => 'Производитель',
        'model' => 'Модель',
        'motherboard' => 'Материнская плата',
        'cpu' => 'Процессор',
        'ram_gb' => 'Оперативная память, ГБ',
        'ram_modules' => 'Модули памяти',
        'gpu' => 'Видеокарта',
        'storage' => 'Накопители',
        'os' => 'Операционная система',
    ];

    /** Многострочные поля. */
    public const MULTILINE = ['ram_modules', 'storage'];

    protected $fillable = [
        'name', 'inventory_number', 'manufacturer', 'model', 'motherboard',
        'cpu', 'ram_gb', 'ram_modules', 'gpu', 'storage', 'os', 'extra',
    ];

    protected function casts(): array
    {
        return ['extra' => 'array'];
    }

    protected static function booted(): void
    {
        static::created(function (self $computer) {
            $values = array_filter(
                $computer->only(array_keys(self::FIELDS)),
                fn ($value) => $value !== null
            );

            if ($values === []) {
                return;
            }

            $lines = ['Добавлен компьютер:'];
            foreach ($values as $field => $value) {
                $lines[] = self::FIELDS[$field] . ": {$value}";
            }

            WorkplaceHistory::record(
                Workplace::findOrFail($computer->workplace_id),
                'Изменение характеристик компьютера', implode("\n", $lines), [], $values
            );
        });

        static::updated(function (self $computer) {
            $types = [
                'name' => 'Изменение имени компьютера',
                'inventory_number' => 'Изменение инвентарного номера',
                'motherboard' => 'Замена комплектующих',
                'cpu' => 'Замена комплектующих',
                'ram_gb' => 'Замена комплектующих',
                'ram_modules' => 'Замена комплектующих',
                'gpu' => 'Замена комплектующих',
                'storage' => 'Замена комплектующих',
            ];

            $fields = [];
            foreach (self::FIELDS + ['extra' => 'Дополнительные характеристики'] as $field => $label) {
                $fields[$field] = [$types[$field] ?? 'Изменение характеристик компьютера', $label];
            }

            WorkplaceHistory::recordChanges(
                Workplace::findOrFail($computer->workplace_id), $computer, $fields, 'Компьютер'
            );
        });
    }
}
