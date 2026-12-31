<?php

use App\Support\VisitClassifier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * تصحيح زيارات اتصنّفت غلط قبل إصلاح مقارنة النطاقات:
 * المقارنة كانت بجزء من الاسم، فمثلاً «cool-fix.com» اتحسبت «Twitter / X» (لأن جواها x.com).
 * بنعيد حساب المصدر للزيارات اللي نوعها بحث/AI/سوشيال وليها referer_host،
 * ومابنلمسش زيارات الإعلانات ولا بوتات الذكاء الاصطناعي ولا الزيارات المباشرة/الداخلية.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('visits')) {
            return;
        }

        DB::table('visits')
            ->whereIn('source_type', ['search', 'ai', 'social'])
            ->whereNotNull('referer_host')
            ->where('referer_host', '!=', '')
            ->select(['referer_host', 'source_type', 'source_name'])
            ->distinct()
            ->get()
            ->each(function ($row) {
                [$type, $name] = VisitClassifier::sourceForHost($row->referer_host);

                if ($type === $row->source_type && $name === $row->source_name) {
                    return;
                }

                DB::table('visits')
                    ->where('referer_host', $row->referer_host)
                    ->where('source_type', $row->source_type)
                    ->where('source_name', $row->source_name)
                    ->update(['source_type' => $type, 'source_name' => $name]);
            });
    }

    public function down(): void
    {
        // تصحيح بيانات: مفيش رجوع للتصنيف الغلط.
    }
};
