<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workplace_histories', function (Blueprint $table) {
            $table->id();
            // История остаётся и после удаления рабочего места.
            $table->foreignId('workplace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('workplace_title');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->text('description');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workplace_histories');
    }
};
