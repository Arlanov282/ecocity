<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100)->index();
            $table->string('email', 191)->index();
            $table->string('phone', 12);
            $table->string('format', 10);
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->string('comment', 1000)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('reject_reason', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->cascadeOnUpdate();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            // Не более одной заявки «на рассмотрении» с одним email.
            $table->string('pending_email', 191)->nullable()
                ->storedAs("(CASE WHEN `status` = 'pending' THEN `email` ELSE NULL END)");
            $table->unique('pending_email', 'volunteer_one_pending');
            $table->index('created_at');
        });

        // Удобное время участия — отдельная таблица (1НФ: без списков в одном поле).
        Schema::create('volunteer_application_slots', function (Blueprint $table) {
            $table->foreignId('volunteer_application_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('slot', 20);
            $table->primary(['volunteer_application_id', 'slot']);
        });

        DB::statement("ALTER TABLE volunteer_applications ADD CONSTRAINT chk_volunteer_status CHECK (status IN ('pending','approved','rejected'))");
        DB::statement("ALTER TABLE volunteer_applications ADD CONSTRAINT chk_volunteer_format CHECK (format IN ('individual','team'))");
        DB::statement("ALTER TABLE volunteer_application_slots ADD CONSTRAINT chk_volunteer_slot CHECK (slot IN ('weekday_morning','weekday_evening','weekend'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_application_slots');
        Schema::dropIfExists('volunteer_applications');
    }
};
