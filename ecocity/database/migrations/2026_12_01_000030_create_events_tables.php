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
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('address', 255);
            $table->unsignedSmallInteger('capacity');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at')->index();
            $table->enum('status', ['draft', 'open', 'closed', 'completed', 'cancelled'])->default('draft')->index();
            $table->string('cancel_reason', 1000)->nullable();
            // Базовое имя файлов изображения (превью и полная версия в WebP)
            $table->string('image', 64)->nullable();
            // Версия записи для оптимистической блокировки
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();
            $table->index('title');
            $table->index(['status', 'starts_at']);
        });

        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_capacity CHECK (capacity > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_period CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_registration CHECK (registration_ends_at >= registration_starts_at)');

        Schema::create('event_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('from_status', ['draft', 'open', 'closed', 'completed', 'cancelled'])->nullable();
            $table->enum('to_status', ['draft', 'open', 'closed', 'completed', 'cancelled']);
            // NULL — переход выполнен системой
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->string('comment', 1000)->nullable();
            $table->timestamp('created_at')->index();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->enum('status', ['confirmed', 'waitlist', 'cancelled_team', 'excluded_admin', 'cancelled_event', 'waitlist_expired']);
            // Учитываемый размер команды в листе ожидания (см. decisions.md)
            $table->unsignedSmallInteger('team_size');
            $table->timestamp('waitlisted_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 1000)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            // Момент фиксации снимка состава (закрытие регистрации)
            $table->timestamp('snapshot_locked_at')->nullable();
            $table->timestamps();
            // Не более одной действующей регистрации команды на мероприятие
            $table->string('active_key', 41)
                ->storedAs("IF(`status` IN ('confirmed','waitlist'), CONCAT(`event_id`, '-', `team_id`), NULL)")->nullable();
            $table->unique('active_key', 'registrations_one_active');
            $table->index(['event_id', 'status', 'waitlisted_at']);
            $table->index(['team_id', 'status']);
        });

        DB::statement('ALTER TABLE registrations ADD CONSTRAINT chk_registrations_size CHECK (team_size > 0)');

        Schema::create('registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            // NULL — присутствие ещё не отмечено
            $table->boolean('attended')->nullable();
            $table->timestamp('attendance_marked_at')->nullable();
            $table->unique(['registration_id', 'user_id']);
            $table->index(['user_id', 'attended']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_members');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('event_status_changes');
        Schema::dropIfExists('events');
    }
};
