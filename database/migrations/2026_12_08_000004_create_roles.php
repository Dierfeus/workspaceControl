<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
        });

        // id = 1 — инженер: он же роль по умолчанию, поэтому существующие пользователи не теряют доступ.
        DB::table('roles')->insert([
            ['code' => 'engineer', 'name' => 'Инженер'],
            ['code' => 'technician', 'name' => 'Техник'],
            ['code' => 'teacher', 'name' => 'Преподаватель'],
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->default(1)->constrained('roles');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });
        Schema::dropIfExists('roles');
    }
};
