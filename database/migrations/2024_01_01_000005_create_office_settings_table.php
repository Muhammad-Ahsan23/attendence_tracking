<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('office_settings')) return;

        Schema::create('office_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();   // e.g. 'office_start_time'
            $table->string('value');            // e.g. '17:00'
            $table->string('label');            // Human-readable label
            $table->string('type')->default('time'); // time | number | boolean
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // ── Seed default settings ────────────────────────────────────────────
        $defaults = [
            [
                'key'         => 'office_start_time',
                'value'       => '17:00',
                'label'       => 'Office Start Time',
                'type'        => 'time',
                'description' => 'Employees can check in from this time onwards',
            ],
            [
                'key'         => 'late_threshold_time',
                'value'       => '17:30',
                'label'       => 'Late Threshold Time',
                'type'        => 'time',
                'description' => 'Check-ins after this time are marked as Late',
            ],
            [
                'key'         => 'checkin_cutoff_time',
                'value'       => '18:00',
                'label'       => 'Check-in Cutoff Time',
                'type'        => 'time',
                'description' => 'No check-in allowed after this time (same day)',
            ],
            [
                'key'         => 'next_day_window_end',
                'value'       => '02:00',
                'label'       => 'Next-Day Mark Window (End)',
                'type'        => 'time',
                'description' => 'After midnight, employees can mark previous-day attendance until this time',
            ],
            [
                'key'         => 'checkout_feedback_required',
                'value'       => '0',
                'label'       => 'Require Feedback on Checkout',
                'type'        => 'boolean',
                'description' => 'If enabled, employees must leave a note when checking out',
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('office_settings')->insertOrIgnore([
                ...$row,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('office_settings');
    }
};
