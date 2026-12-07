<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            // Хранится только SHA-256 токена (64 hex-символа).
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('uses')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE team_invites ADD CONSTRAINT chk_invites_uses CHECK (max_uses > 0 AND uses <= max_uses)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invites');
    }
};
