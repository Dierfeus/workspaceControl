<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    protected $fillable = [
        'workplace_id', 'device_category_id', 'name', 'manufacturer',
        'model', 'inventory_number', 'serial_number', 'note',
    ];

    protected static function booted(): void
    {
        static::created(fn (self $device) => WorkplaceHistory::record(
            Workplace::findOrFail($device->workplace_id),
            'Добавление устройства', 'Добавлено: ' . $device->label(), [], $device->getAttributes()
        ));

        static::deleted(fn (self $device) => WorkplaceHistory::record(
            Workplace::findOrFail($device->workplace_id),
            'Удаление устройства', 'Удалено: ' . $device->label(), $device->getAttributes()
        ));

        static::updated(function (self $device) {
            $workplace = Workplace::findOrFail($device->workplace_id);

            if ($device->wasChanged('workplace_id')) {
                $previous = Workplace::findOrFail($device->getOriginal('workplace_id'));

                WorkplaceHistory::record(
                    $previous, 'Удаление устройства',
                    "Перенесено на место {$workplace->title()}: {$device->label()}", $device->getOriginal()
                );
                WorkplaceHistory::record(
                    $workplace, 'Добавление устройства',
                    "Перенесено с места {$previous->title()}: {$device->label()}", [], $device->getAttributes()
                );
            }

            if ($device->wasChanged('device_category_id')) {
                $old = DeviceCategory::find($device->getOriginal('device_category_id'))?->name;
                $new = DeviceCategory::find($device->device_category_id)?->name;

                WorkplaceHistory::record(
                    $workplace, 'Изменение устройства', "{$device->label()}\nКатегория: {$old} → {$new}",
                    ['category' => $old], ['category' => $new]
                );
            }

            WorkplaceHistory::recordChanges($workplace, $device, [
                'inventory_number' => ['Изменение инвентарного номера', 'Инвентарный номер'],
                'name' => ['Изменение устройства', 'Название'],
                'manufacturer' => ['Изменение устройства', 'Производитель'],
                'model' => ['Изменение устройства', 'Модель'],
                'serial_number' => ['Изменение устройства', 'Серийный номер'],
                'note' => ['Изменение устройства', 'Примечание'],
            ], $device->label());
        });
    }

    /** Краткое описание устройства для истории. */
    public function label(): string
    {
        $text = $this->category()->value('name') . ' «' . $this->name . '»';

        if ($this->model) {
            $text .= ", модель {$this->model}";
        }
        if ($this->inventory_number) {
            $text .= ", инв. № {$this->inventory_number}";
        }
        if ($this->serial_number) {
            $text .= ", с/н {$this->serial_number}";
        }

        return $text;
    }

    public function workplace(): BelongsTo
    {
        return $this->belongsTo(Workplace::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DeviceCategory::class, 'device_category_id');
    }
}
