<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    /** Подписи полей для записей в истории. */
    public const LABELS = [
        'device_category_id' => 'Категория',
        'name' => 'Название',
        'manufacturer' => 'Производитель',
        'model' => 'Модель',
        'inventory_number' => 'Инвентарный номер',
        'serial_number' => 'Серийный номер',
        'note' => 'Примечание',
    ];

    protected $fillable = [
        'workplace_id', 'device_category_id', 'name', 'manufacturer',
        'model', 'inventory_number', 'serial_number', 'note',
    ];

    public function workplace()
    {
        return $this->belongsTo(Workplace::class);
    }

    public function category()
    {
        return $this->belongsTo(DeviceCategory::class, 'device_category_id');
    }

    /** Краткое описание устройства для истории. */
    public function label(): string
    {
        $text = $this->category->name . ' «' . $this->name . '»';

        if ($this->inventory_number) {
            $text .= ', инв. № ' . $this->inventory_number;
        }

        return $text;
    }
}
