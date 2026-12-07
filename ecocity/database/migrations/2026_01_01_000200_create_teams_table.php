<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->index();
            // Нормализованное название: нижний регистр + схлопнутые пробелы (заполняет модель).
            $table->string('name_key', 50);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('disbanded_at')->nullable()->index();
            $table->timestamps();
            // MySQL не умеет частичные индексы: генерируемый столбец равен name_key
            // только для нерасформированных команд, NULL в UNIQUE не конфликтуют.
            $table->string('active_name_key', 50)->nullable()
                ->storedAs('(CASE WHEN `disbanded_at` IS NULL THEN `name_key` ELSE NULL END)');
            $table->unique('active_name_key', 'teams_active_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
