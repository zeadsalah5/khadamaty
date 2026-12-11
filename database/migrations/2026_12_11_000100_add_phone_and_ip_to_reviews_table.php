<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فورم «اكتب تقييمك» على /reviews: رقم موبايل اختياري (مابيظهرش — للمراجعة بس) + IP (ضد السبام).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('service');
            $table->string('ip', 45)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['phone', 'ip']);
        });
    }
};
