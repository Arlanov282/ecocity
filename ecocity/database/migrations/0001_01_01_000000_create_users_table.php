<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // Нормализованный вид +77011234567
            $table->string('phone', 12)->unique();
            // Хранится в нижнем регистре, уникальность — на уровне БД
            $table->string('email', 191)->unique();
            $table->string('password');
            $table->enum('role', ['user', 'admin'])->default('user')->index();
            $table->boolean('is_blocked')->default(false)->index();
            $table->string('blocked_reason', 500)->nullable();
            $table->timestamp('blocked_at')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->timestamps();
            $table->index('created_at');
            $table->index('name');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
