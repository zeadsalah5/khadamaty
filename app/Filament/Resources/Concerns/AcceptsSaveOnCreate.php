<?php

namespace App\Filament\Resources\Concerns;

/**
 * صفحات الإنشاء في Filament فيها create() بس، وsave() موجودة في صفحات التعديل.
 * أي طلب بيبعت «save» لصفحة إنشاء كان بيرجع 500 (MethodNotFoundException) قبل حتى ما البيانات تتقرا
 * — ده اللي كان بيحصل في /admin/area-service-pages/create. هنا save() بتعمل نفس اللي بيعمله زرار «إنشاء».
 *
 * بيُستخدم في كل صفحات Create*. (ممنوع في صفحات Edit: هناك save() الأصلية.)
 */
trait AcceptsSaveOnCreate
{
    public function save(): void
    {
        $this->create();
    }
}
