<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 50)->unique();
            $table->string('description', 500);
            // Имя SVG-иконки из public/images/icons
            $table->string('icon', 50);
            // Изображение-заглушка для мероприятий направления (public/images/placeholders)
            $table->string('placeholder', 100);
            $table->unsignedSmallInteger('sort')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directions');
    }
};
