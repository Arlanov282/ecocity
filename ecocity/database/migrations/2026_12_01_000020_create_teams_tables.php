<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            // Название хранится уже нормализованным: обрезка и схлопывание пробелов
            $table->string('name', 50);
            $table->text('description')->nullable();
            $table->timestamp('disbanded_at')->nullable()->index();
            $table->timestamps();
            // MySQL не поддерживает частичные индексы: генерируемый столбец равен
            // названию в нижнем регистре только у нерасформированной команды,
            // у расформированных — NULL (NULL не участвует в проверке уникальности).
            $table->string('active_name_key', 50)
                ->storedAs('IF(`disbanded_at` IS NULL, LOWER(`name`), NULL)')
                ->nullable();
            $table->unique('active_name_key', 'teams_active_name_unique');
            $table->index('name');
        });

        Schema::create('team_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('is_captain')->default(false);
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();
            $table->enum('end_reason', ['left', 'kicked_by_captain', 'kicked_by_admin', 'blocked', 'disbanded'])->nullable();
            // Не более одного активного членства пользователя
            $table->unsignedBigInteger('active_user_key')
                ->storedAs('IF(`left_at` IS NULL, `user_id`, NULL)')->nullable();
            // Не более одного капитана в команде
            $table->unsignedBigInteger('captain_team_key')
                ->storedAs('IF(`left_at` IS NULL AND `is_captain` = 1, `team_id`, NULL)')->nullable();
            $table->unique('active_user_key', 'memberships_one_active_per_user');
            $table->unique('captain_team_key', 'memberships_one_captain_per_team');
            $table->index(['team_id', 'left_at']);
        });

        DB::statement('ALTER TABLE team_memberships ADD CONSTRAINT chk_membership_dates CHECK (left_at IS NULL OR left_at >= joined_at)');

        Schema::create('join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->enum('status', ['pending', 'approved', 'rejected', 'withdrawn', 'annulled'])->default('pending');
            $table->string('comment', 1000)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            // Не более одной заявки на рассмотрении от пользователя в команду
            $table->string('pending_key', 41)
                ->storedAs("IF(`status` = 'pending', CONCAT(`team_id`, '-', `user_id`), NULL)")->nullable();
            $table->unique('pending_key', 'join_requests_one_pending');
            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            // SHA-256 от токена; сам токен не хранится
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('uses')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE invites ADD CONSTRAINT chk_invite_uses CHECK (max_uses > 0 AND uses <= max_uses)');
    }

    public function down(): void
    {
        Schema::dropIfExists('invites');
        Schema::dropIfExists('join_requests');
        Schema::dropIfExists('team_memberships');
        Schema::dropIfExists('teams');
    }
};
