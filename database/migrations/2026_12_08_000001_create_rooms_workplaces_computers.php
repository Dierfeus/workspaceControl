<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('workplaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('inventoried_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['room_id', 'name']);
        });

        Schema::create('computers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workplace_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('inventory_number')->nullable()->index();
            $table->string('manufacturer')->nullable();
            $table->string('model')->nullable();
            $table->string('motherboard')->nullable();
            $table->string('cpu')->nullable();
            $table->unsignedInteger('ram_gb')->nullable();
            $table->text('ram_modules')->nullable();
            $table->string('gpu')->nullable();
            $table->text('storage')->nullable();
            $table->string('os')->nullable();
            $table->json('extra')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('computers');
        Schema::dropIfExists('workplaces');
        Schema::dropIfExists('rooms');
    }
};
