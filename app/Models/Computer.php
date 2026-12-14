<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Computer extends Model
{
    /** Поля формы и их подписи. */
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

    /** Поля, которые вводятся в несколько строк. */
    public const MULTILINE = ['ram_modules', 'storage'];

    protected $fillable = [
        'name', 'inventory_number', 'manufacturer', 'model', 'motherboard',
        'cpu', 'ram_gb', 'ram_modules', 'gpu', 'storage', 'os',
    ];

    public function workplace()
{
    return $this->belongsTo(Workplace::class);
}
}
