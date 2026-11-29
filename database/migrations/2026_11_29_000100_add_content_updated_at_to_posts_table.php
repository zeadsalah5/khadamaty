<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * تاريخ آخر تعديل حقيقي في محتوى المقال.
 *
 * updated_at بيتغيّر مع أي حفظ (حتى لو مجرد تعديل حالة أو إعادة توليد)، فكان
 * بيطلع في dateModified و lastmod كأن كل المقالات اتحدّثت في نفس اللحظة —
 * وده بيتقري كـ "تجديد وهمي". الحقل الجديد مابيتحرّكش غير لما حقل محتوى
 * فعلي يتغيّر (العنوان/الملخّص/المتن/الغلاف/الـ SEO).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('content_updated_at')->nullable()->after('published_at');
        });

        // البداية: تاريخ النشر — مش updated_at، عشان مانورّثش التواريخ الوهمية.
        DB::table('posts')->update([
            'content_updated_at' => DB::raw('published_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('content_updated_at');
        });
    }
};
