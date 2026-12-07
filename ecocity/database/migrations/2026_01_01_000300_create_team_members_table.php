<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // История членства: записи не удаляются, при выходе заполняются left_at и leave_reason.
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            // RESTRICT: MySQL запрещает CASCADE/SET NULL для базовых столбцов генерируемых столбцов,
            // и историю членства удалять нельзя.
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('is_captain')->default(false);
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();
            $table->string('leave_reason', 20)->nullable();
            $table->timestamps();

            $table->unsignedBigInteger('active_user_id')->nullable()
                ->storedAs('(CASE WHEN `left_at` IS NULL THEN `user_id` ELSE NULL END)');
            $table->unsignedBigInteger('active_captain_team_id')->nullable()
                ->storedAs('(CASE WHEN `left_at` IS NULL AND `is_captain` = 1 THEN `team_id` ELSE NULL END)');

            $table->unique('active_user_id', 'team_members_one_active_team');
            $table->unique('active_captain_team_id', 'team_members_one_captain');
            $table->index(['team_id', 'left_at']);
        });

        DB::statement("ALTER TABLE team_members ADD CONSTRAINT chk_team_members_reason CHECK (leave_reason IS NULL OR leave_reason IN ('left','kicked_by_captain','kicked_by_admin','blocked','disbanded'))");
        DB::statement('ALTER TABLE team_members ADD CONSTRAINT chk_team_members_dates CHECK (left_at IS NULL OR left_at >= joined_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
