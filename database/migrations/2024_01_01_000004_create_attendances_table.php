<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendances')) return;

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->date('date');
            $table->timestamp('check_in_time')->nullable();
            $table->timestamp('check_out_time')->nullable();
            $table->enum('status', ['present','late','absent','holiday','half_day'])->default('present');
            $table->boolean('is_late')->default(false);
            $table->boolean('is_next_day_mark')->default(false);
            $table->boolean('reason_provided')->default(false);
            $table->text('late_reason')->nullable();
            $table->enum('reason_status', ['pending','approved','rejected'])->nullable();
            $table->text('admin_remark')->nullable();
            $table->string('check_in_ip')->nullable();
            $table->string('check_out_ip')->nullable();
            $table->boolean('is_holiday')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
