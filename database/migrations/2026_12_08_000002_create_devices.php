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
            $table->string('name');
            // Обязательная периферия: если её нет у места, карточка предложит добавить.
            $table->boolean('is_required')->default(false);
        });

        DB::table('device_categories')->insert([
            ['name' => 'Монитор', 'is_required' => true],
            ['name' => 'Клавиатура', 'is_required' => true],
            ['name' => 'Мышь', 'is_required' => true],
            ['name' => 'Наушники / гарнитура', 'is_required' => false],
            ['name' => 'Веб-камера', 'is_required' => false],
            ['name' => 'ИБП', 'is_required' => false],
            ['name' => 'Принтер', 'is_required' => false],
            ['name' => 'Сканер', 'is_required' => false],
            ['name' => 'Другое', 'is_required' => false],
        ]);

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
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
        Schema::dropIfExists('device_categories');
    }
};
