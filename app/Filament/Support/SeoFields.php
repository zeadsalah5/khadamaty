<?php

namespace App\Filament\Support;

use Filament\Forms;

/**
 * حقل «وصف SEO» الموحّد لكل الشاشات.
 * الحد 255 (زي عمود الداتابيز). من غير maxlength في المتصفح عشان النص الطويل مايتقصّش بصمت:
 * الزيادة بتطلّع رسالة خطأ واضحة ومابيتحفظش حاجة. وعدّاد حروف مباشر تحت الحقل.
 */
class SeoFields
{
    public const MAX = 255;

    public static function description(string $name = 'seo_description'): Forms\Components\Textarea
    {
        return Forms\Components\Textarea::make($name)
            ->label('وصف SEO')
            ->rows(3)
            ->live(debounce: 500)
            ->rules(['nullable', 'string', 'max:' . self::MAX])
            ->validationMessages([
                'max' => 'الوصف أطول من ' . self::MAX . ' حرف. قصّره ومااتحفظش حاجة.',
            ])
            ->helperText(function (?string $state): string {
                $n = mb_strlen((string) $state);
                $hint = $n === 0 ? 'فاضي = بيتاخد الملخّص.'
                    : ($n > self::MAX ? 'أطول من المسموح!'
                    : ($n < 150 ? 'قصير شوية.'
                    : ($n <= 160 ? 'ممتاز.' : 'جوجل بيقصّ الوصف بعد حوالي 160 حرف، فالزيادة مش هتبان في نتايج البحث.')));

                return 'عدد الحروف: ' . $n . ' من ' . self::MAX . ' — الأفضل 150–160. ' . $hint;
            });
    }
}
