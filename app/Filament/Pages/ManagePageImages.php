<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ManagesSettings;
use App\Support\ImageUploads;
use Filament\Forms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;

/**
 * «صور الصفحات»: صورة غلاف اختيارية لكل صفحة ثابتة (12 صفحة) (مالهاش شاشة في الداشبورد).
 * بتتخزّن في settings: page_image_{key} (اسم الملف في disk «pages») وpage_image_alt_{key}.
 * بتظهر تحت عنوان الصفحة عبر <x-page-image>. مفيش صورة = مفيش حاجة.
 */
class ManagePageImages extends Page implements HasForms
{
    use ManagesSettings;

    /** مفتاح الإعداد => [اسم الصفحة، الرابط]. */
    public const PAGES = [
        'about'           => ['مين إحنا', '/about'],
        'services'        => ['الخدمات', '/services'],
        'prices'          => ['الأسعار والباقات', '/prices'],
        'faq'             => ['الأسئلة الشائعة', '/faq'],
        'contact'         => ['اتصل بينا', '/contact'],
        'request_service' => ['اطلب خدمة', '/request-service'],
        'diagnose'        => ['شخّص عطل التكييف', '/diagnose'],
        'ac_calculator'   => ['حاسبة قدرة التكييف', '/ac-calculator'],
        'warranty'        => ['الضمان', '/warranty'],
        'areas'           => ['مناطق الخدمة', '/areas'],
        'brands'          => ['الماركات', '/brands'],
        'blog'            => ['المدونة', '/blog'],
    ];

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'المحتوى';

    protected static ?string $navigationLabel = 'صور الصفحات';

    protected static ?string $title = 'صور الصفحات';

    protected static ?int $navigationSort = 90;

    protected static string $view = 'filament.pages.settings';

    /** محتوى: الأدمن والمحرّر. */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->isAdmin() || $user?->isEditor());
    }

    protected function keyGroups(): array
    {
        $map = [];
        foreach (array_keys(self::PAGES) as $key) {
            $map['page_image_' . $key] = 'page_images';
            $map['page_image_alt_' . $key] = 'page_images';
        }

        return $map;
    }

    protected function schemaComponents(): array
    {
        $sections = [
            Forms\Components\Placeholder::make('page_images_hint')
                ->label('')
                ->content('صورة اختيارية لكل صفحة، بتظهر تحت العنوان بنسبة 16:9. لو مفيش صورة الصفحة بتفضل زي ما هي. والنص البديل لو فاضي بيتحط عنوان الصفحة.'),
        ];

        foreach (self::PAGES as $key => [$label, $url]) {
            $sections[] = Forms\Components\Section::make($label)
                ->description($url)
                ->collapsible()
                ->schema([
                    Forms\Components\FileUpload::make('page_image_' . $key)
                        ->label('الصورة (اختياري)')
                        ->image()->disk('pages')->visibility('public')->maxSize(4096)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->saveUploadedFileUsing(fn ($file) => ImageUploads::storeWebp($file, 'pages'))
                        ->imagePreviewHeight('120'),
                    Forms\Components\TextInput::make('page_image_alt_' . $key)
                        ->label('نص بديل للصورة')->maxLength(255),
                ])->columns(2);
        }

        return $sections;
    }
}
