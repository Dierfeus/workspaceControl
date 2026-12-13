<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date');
            $table->text('comment')->nullable();
            $table->string('status')->default('planned'); // planned, in_progress, completed, cancelled
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Аудитории, назначенные на обход.
        Schema::create('round_rooms', function (Blueprint $table) {
            $table->foreignId('round_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->primary(['round_id', 'room_id']);
        });

        // Журнал обхода: назначение, изменения, начало, завершение.
        Schema::create('round_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('event');
            $table->timestamp('created_at')->useCurrent();
        });

        // Отметка рабочего места в обходе. Нет строки — место не проверялось.
        Schema::create('workplace_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workplace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('result'); // ok или fault
            $table->text('comment')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
            $table->unique(['round_id', 'workplace_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workplace_checks');
        Schema::dropIfExists('round_events');
        Schema::dropIfExists('round_rooms');
        Schema::dropIfExists('rounds');
    }
};
