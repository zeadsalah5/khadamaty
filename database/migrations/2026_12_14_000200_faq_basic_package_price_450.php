<?php

use App\Models\Faq;
use Illuminate\Database\Migrations\Migration;

/**
 * تكملة لتعديل سعر الباقة الأساسية (550 ← 450): سؤال «سعر صيانة وغسيل التكييف بكام؟»
 * في الأسئلة الشائعة كان لسه بيقول «تبدأ من 550». بيتعدّل بس لو النص لسه زي ما هو.
 */
return new class extends Migration
{
    public function up(): void
    {
        $old = 'الباقة الأساسية تبدأ من 550 جنيه';
        $new = 'الباقة الأساسية تبدأ من 450 جنيه';

        Faq::query()
            ->where('answer', 'like', '%' . $old . '%')
            ->each(fn (Faq $faq) => $faq->update(['answer' => str_replace($old, $new, $faq->answer)]));
    }

    public function down(): void
    {
        // تعديل محتوى — مالوش رجوع آلي.
    }
};
