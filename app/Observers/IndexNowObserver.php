<?php

namespace App\Observers;

use App\Support\IndexNow;
use Illuminate\Database\Eloquent\Model;

/** بيضيف رابط الصفحة لطابور IndexNow بعد أي حفظ أو حذف (لو صفحتها منشورة أو كانت منشورة). */
class IndexNowObserver
{
    public function saved(Model $model): void
    {
        IndexNow::queueModel($model);
    }

    public function deleted(Model $model): void
    {
        IndexNow::queueModel($model, deleted: true);
    }
}
