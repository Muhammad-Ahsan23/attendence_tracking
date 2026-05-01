<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('attendances', 'checkout_note')) {
                $table->text('checkout_note')->nullable()->after('check_out_ip');
            }
            if (!Schema::hasColumn('attendances', 'checkout_mood')) {
                // emoji mood: great | good | okay | tired | stressed
                $table->string('checkout_mood', 20)->nullable()->after('checkout_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['checkout_note', 'checkout_mood']);
        });
    }
};
