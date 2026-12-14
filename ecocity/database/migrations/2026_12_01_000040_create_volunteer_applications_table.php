<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email', 191)->index();
            $table->string('phone', 12);
            $table->enum('format', ['individual', 'team']);
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            // Удобное время: подмножество {weekday_morning, weekday_evening, weekend}
            $table->json('time_slots');
            $table->string('comment', 1000)->nullable();
            $table->timestamp('consent_at');
            $table->string('ip_address', 45);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason', 1000)->nullable();
            // Пользователь, созданный при одобрении
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
