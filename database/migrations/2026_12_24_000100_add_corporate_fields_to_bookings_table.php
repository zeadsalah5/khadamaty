<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * طلبات عقود الشركات (/corporate-ac-contracts) بتتسجل في نفس جدول الحجوزات:
 * kind = home (حجز عادي) أو corporate (عقد شركة)، واسم الشركة ووظيفة المسؤول،
 * وestimate = تفاصيل الحاسبة (عدد الأجهزة لكل نوع، الدورية، الاستجابة، والتقدير) محسوبة على السيرفر.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('kind', 20)->default('home')->index()->after('id');
            $table->string('company', 120)->nullable()->after('name');
            $table->string('contact_role', 80)->nullable()->after('company');
            $table->json('estimate')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['kind']);
            $table->dropColumn(['kind', 'company', 'contact_role', 'estimate']);
        });
    }
};
