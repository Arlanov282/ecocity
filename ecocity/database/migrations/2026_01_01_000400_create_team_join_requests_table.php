<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->string('status', 20)->default('pending');
            $table->string('captain_comment', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            // Не более одной заявки «на рассмотрении» от пользователя в одну команду.
            $table->string('pending_key', 41)->nullable()
                ->storedAs("(CASE WHEN `status` = 'pending' THEN CONCAT(`team_id`, '-', `user_id`) ELSE NULL END)");
            $table->unique('pending_key', 'join_requests_one_pending');
            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        DB::statement("ALTER TABLE team_join_requests ADD CONSTRAINT chk_join_requests_status CHECK (status IN ('pending','approved','rejected','withdrawn','annulled'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('team_join_requests');
    }
};
