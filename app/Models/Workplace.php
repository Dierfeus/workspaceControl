<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workplace extends Model
{
    /** Подписи полей для записей в истории. */
    public const LABELS = [
        'name' => 'Название места',
        'inventoried_at' => 'Дата инвентаризации',
        'note' => 'Примечание',
    ];

    protected $fillable = ['room_id', 'name', 'inventoried_at', 'note'];

    protected function casts(): array
    {
        return ['inventoried_at' => 'date'];
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function computer()
    {
        return $this->hasOne(Computer::class);
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function problems()
    {
        return $this->hasMany(Problem::class);
    }

    public function histories()
    {
        return $this->hasMany(WorkplaceHistory::class);
    }

    /** Сохраняет данные компьютера и записывает изменения в историю. */
    public function saveComputer(array $data): void
    {
        $computer = $this->computer ?? new Computer();
        $computer->workplace_id = $this->id;
        $computer->fill($data);

        $text = WorkplaceHistory::changes($computer, Computer::FIELDS);
        $computer->save();

        if ($text != '') {
            WorkplaceHistory::add($this, 'Изменение характеристик компьютера', $text);
        }
    }
}
