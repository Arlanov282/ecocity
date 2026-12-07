<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->foreignId('direction_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->text('description');
            // Все даты — DATETIME в UTC.
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('address', 255);
            $table->unsignedInteger('capacity');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at')->index();
            $table->string('status', 20)->default('draft');
            $table->string('cancel_reason', 500)->nullable();
            $table->string('image', 64)->nullable();
            // Версия записи для оптимистической блокировки.
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index('title');
        });

        DB::statement("ALTER TABLE events ADD CONSTRAINT chk_events_status CHECK (status IN ('draft','open','closed','completed','cancelled'))");
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_capacity CHECK (capacity > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_dates CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_registration CHECK (registration_ends_at >= registration_starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
