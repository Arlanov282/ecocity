<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->string('status', 30);
            // Учитываемый размер команды (для листа ожидания и истории); места считаются по registration_members.
            $table->unsignedSmallInteger('team_size');
            $table->timestamp('waitlisted_at', 6)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('reason', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            // Не более одной действующей регистрации (подтверждённой или в листе ожидания) команды на мероприятие.
            $table->string('active_key', 41)->nullable()
                ->storedAs("(CASE WHEN `status` IN ('confirmed','waitlist') THEN CONCAT(`event_id`, '-', `team_id`) ELSE NULL END)");
            $table->unique('active_key', 'registrations_one_active');
            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index('waitlisted_at');
        });

        DB::statement("ALTER TABLE event_registrations ADD CONSTRAINT chk_registrations_status CHECK (status IN ('confirmed','waitlist','cancelled_by_team','excluded_by_admin','cancelled_by_event','waitlist_expired'))");
        DB::statement('ALTER TABLE event_registrations ADD CONSTRAINT chk_registrations_size CHECK (team_size > 0)');

        // Состав (снимок) регистрации и отметки присутствия.
        Schema::create('registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->boolean('attended')->nullable();
            $table->timestamps();
            $table->unique(['event_registration_id', 'user_id']);
            $table->index(['user_id', 'attended']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_members');
        Schema::dropIfExists('event_registrations');
    }
};
