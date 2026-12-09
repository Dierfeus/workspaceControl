<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            // Обязательная периферия: показывается в карточке, если не указана.
            $table->boolean('is_required')->default(false);
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workplace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_category_id')->constrained('device_categories');
            $table->string('name');
            $table->string('manufacturer')->nullable();
            $table->string('model')->nullable();
            $table->string('inventory_number')->nullable()->index();
            $table->string('serial_number')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        // Справочник типов оборудования (первые три — обязательная периферия).
        DB::table('device_categories')->insert([
            ['code' => 'monitor', 'name' => 'Монитор', 'is_required' => true],
            ['code' => 'keyboard', 'name' => 'Клавиатура', 'is_required' => true],
            ['code' => 'mouse', 'name' => 'Мышь', 'is_required' => true],
            ['code' => 'headset', 'name' => 'Наушники / гарнитура', 'is_required' => false],
            ['code' => 'webcam', 'name' => 'Веб-камера', 'is_required' => false],
            ['code' => 'ups', 'name' => 'ИБП', 'is_required' => false],
            ['code' => 'printer', 'name' => 'Принтер', 'is_required' => false],
            ['code' => 'scanner', 'name' => 'Сканер', 'is_required' => false],
            ['code' => 'other', 'name' => 'Другое', 'is_required' => false],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
        Schema::dropIfExists('device_categories');
    }
};
