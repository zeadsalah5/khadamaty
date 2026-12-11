<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * معرض الأعمال: ربط المشروع بخدمة (لينك في بلوك «عايز خدمة زي دي؟») + alt لكل صورة.
 * - service_id: اختياري. فاضي = البلوك من غير لينك زي ما هو.
 * - cover_alt: alt صورة الغلاف. فاضي = عنوان المشروع.
 * - gallery: [{image, alt}] — صور المعرض بالـ alt بتاع كل واحدة. بنملاها من images الموجودة
 *   (alt فاضي = «العنوان — صورة N» زي دلوقتي). images بيفضل متزامن من الموديل.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('service_id')->nullable()->after('area_name')
                ->constrained('services')->nullOnDelete();
            $table->string('cover_alt', 160)->nullable()->after('cover');
            $table->json('gallery')->nullable()->after('images');
        });

        DB::table('projects')->orderBy('id')->get(['id', 'images'])->each(function ($row) {
            $images = json_decode((string) $row->images, true);
            if (! is_array($images) || $images === []) {
                return;
            }
            $gallery = collect($images)->filter()->values()
                ->map(fn ($path) => ['image' => $path, 'alt' => null])->all();
            DB::table('projects')->where('id', $row->id)
                ->update(['gallery' => json_encode($gallery, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_id');
            $table->dropColumn(['cover_alt', 'gallery']);
        });
    }
};
