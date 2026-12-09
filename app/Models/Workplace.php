<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workplace extends Model
{
    protected $fillable = ['room_id', 'name', 'inventoried_at', 'note'];

    protected function casts(): array
    {
        return ['inventoried_at' => 'date'];
    }

    protected static function booted(): void
    {
        static::created(fn (self $workplace) => WorkplaceHistory::record(
            $workplace, 'Создание', "Создано рабочее место {$workplace->title()}."
        ));

        static::updated(function (self $workplace) {
            if ($workplace->wasChanged('room_id')) {
                $old = Room::find($workplace->getOriginal('room_id'))?->name;
                $new = Room::find($workplace->room_id)?->name;

                WorkplaceHistory::record(
                    $workplace, 'Перемещение', "Аудитория: {$old} → {$new}",
                    ['room' => $old], ['room' => $new]
                );
            }

            WorkplaceHistory::recordChanges($workplace, $workplace, [
                'name' => ['Изменение сведений', 'Название места'],
                'inventoried_at' => ['Изменение сведений', 'Дата инвентаризации'],
                'note' => ['Изменение сведений', 'Примечание'],
            ]);
        });

        // До удаления: сохраняем, что стояло на месте.
        static::deleting(function (self $workplace) {
            $computer = $workplace->computer()->first();
            $devices = $workplace->devices()->with('category')->get();

            $lines = ["Удалено рабочее место {$workplace->title()}."];

            if ($computer) {
                foreach (Computer::FIELDS as $field => $label) {
                    if ($computer->$field !== null) {
                        $lines[] = "{$label}: {$computer->$field}";
                    }
                }
            }

            foreach ($devices as $device) {
                $lines[] = $device->label();
            }

            WorkplaceHistory::record($workplace, 'Удаление', implode("\n", $lines), [
                'computer' => $computer?->only(array_keys(Computer::FIELDS)),
                'devices' => $devices->map->only(['name', 'model', 'inventory_number', 'serial_number'])->all(),
            ]);
        });
    }

    /** «Аудитория — место», для записей истории. */
    public function title(): string
    {
        return Room::find($this->room_id)?->name . ' — ' . $this->name;
    }

    public function histories(): HasMany
    {
        return $this->hasMany(WorkplaceHistory::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function computer(): HasOne
    {
        return $this->hasOne(Computer::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function problems(): HasMany
    {
        return $this->hasMany(Problem::class);
    }
}
