<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * «أهم المناطق»: القوايم المختصرة (الرئيسية، مين إحنا، الفوتر) بتعرض أهم 8 + «كل المناطق».
 * صفحة /areas نفسها بتفضل فيها كل المناطق.
 * الترتيب الأوّلي من صاحب الموقع (11 ديسمبر) — بيتعدّل بعد كده من الداشبورد.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('h1');
            $table->unsignedSmallInteger('featured_order')->nullable()->after('is_featured');
        });

        $featured = ['tagamoa', 'nasr-city', '6th-october', 'sheikh-zayed', 'madinaty', 'heliopolis', 'maadi', 'shorouk'];
        foreach ($featured as $i => $slug) {
            DB::table('areas')->where('slug', $slug)->update(['is_featured' => true, 'featured_order' => $i + 1]);
        }
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn(['is_featured', 'featured_order']);
        });
    }
};
