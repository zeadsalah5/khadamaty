<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ManagesSettings;
use App\Support\CorporateContracts;
use Filament\Forms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;

/**
 * صفحة عقود الشركات (/corporate-ac-contracts): الأسعار والحاسبة والمحتوى والأسئلة والتتبع.
 * أدمن فقط. الحاسبة بتظهر على الموقع بس لما يبقى فيه سعر زيارة لنوع واحد على الأقل.
 */
class ManageCorporatePage extends Page implements HasForms
{
    use ManagesSettings;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'صفحة عقود الشركات';

    protected static ?string $title = 'صفحة عقود الشركات';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.settings';

    protected function keyGroups(): array
    {
        $keys = [
            'corp_rate_split', 'corp_rate_cassette', 'corp_rate_ducted',
            'corp_desc_split', 'corp_desc_cassette', 'corp_desc_ducted',
            'corp_min_units', 'corp_discount_tiers', 'corp_frequencies', 'corp_sla_options',
            'corp_vat_enabled', 'corp_vat_rate', 'corp_note',
            'corp_seo_title', 'corp_seo_description', 'corp_eyebrow', 'corp_title', 'corp_subtitle',
            'corp_trust', 'corp_features', 'corp_sectors', 'corp_coverage', 'corp_steps',
            'corp_faqs', 'corp_quote_title', 'corp_quote_sub', 'corp_booking_service', 'corp_ads_quote_label',
            'corp_cover', 'corp_cover_alt',
        ];

        return array_fill_keys($keys, 'corporate');
    }

    protected function schemaComponents(): array
    {
        $money = fn (string $key, string $label) => Forms\Components\TextInput::make('corp_rate_' . $key)
            ->label('سعر الزيارة — ' . $label)
            ->numeric()->integer()->minValue(1)->maxValue(1000000)->suffix('ج.م')
            ->helperText('فاضي = النوع ده مايظهرش في الحاسبة.');

        $desc = fn (string $key, string $label) => Forms\Components\Textarea::make('corp_desc_' . $key)
            ->label('الزيارة بتشمل إيه — ' . $label)->rows(2)->maxLength(300);

        $types = CorporateContracts::UNIT_TYPES;

        return [
            Forms\Components\Tabs::make()->tabs([
                Forms\Components\Tabs\Tab::make('الأسعار والحاسبة')->schema([
                    Forms\Components\Placeholder::make('corp_calc_hint')->hiddenLabel()->columnSpanFull()
                        ->content(fn () => CorporateContracts::ready()
                            ? '✅ الحاسبة ظاهرة على الصفحة.'
                            : 'الحاسبة مخفية لحد ما تكتب سعر زيارة لنوع واحد على الأقل. لحد كده الصفحة بتعرض فورم «اطلب عرض سعر» بس.'),
                    $money('split', $types['split']),
                    $desc('split', $types['split']),
                    $money('cassette', $types['cassette']),
                    $desc('cassette', $types['cassette']),
                    $money('ducted', $types['ducted']),
                    $desc('ducted', $types['ducted']),
                    Forms\Components\TextInput::make('corp_min_units')
                        ->label('أقل عدد أجهزة للعقد')->numeric()->integer()->minValue(1)->maxValue(1000)
                        ->helperText('الطلب بعدد أقل بيترفض ويتوجّه لصفحة الحجز العادية. فاضي = من غير حد أدنى.'),
                    Forms\Components\Toggle::make('corp_vat_enabled')->label('إظهار ضريبة القيمة المضافة')->inline(false),
                    Forms\Components\TextInput::make('corp_vat_rate')->label('نسبة الضريبة')
                        ->numeric()->minValue(0)->maxValue(99)->suffix('%'),
                    Forms\Components\Repeater::make('corp_discount_tiers')
                        ->label('خصم الكميات (اختياري)')
                        ->schema([
                            Forms\Components\TextInput::make('min_units')->label('من عدد أجهزة')
                                ->numeric()->integer()->minValue(1)->required(),
                            Forms\Components\TextInput::make('percent')->label('نسبة الخصم')
                                ->numeric()->minValue(0.1)->maxValue(90)->suffix('%')->required(),
                        ])
                        ->columns(2)->reorderable()->addActionLabel('إضافة شريحة')->default([])
                        ->helperText('الشريحة الأعلى اللي العدد وصلها هي اللي بتتطبق.')
                        ->columnSpanFull(),
                    Forms\Components\Repeater::make('corp_frequencies')
                        ->label('دورية الزيارات')
                        ->schema([
                            Forms\Components\TextInput::make('label')->label('الاسم')->required()->maxLength(40),
                            Forms\Components\TextInput::make('visits')->label('عدد الزيارات في السنة')
                                ->numeric()->integer()->minValue(1)->maxValue(52)->required(),
                            Forms\Components\TextInput::make('fit')->label('مناسبة لـ')->maxLength(120),
                        ])
                        ->columns(3)->reorderable()->addActionLabel('إضافة دورية')
                        ->columnSpanFull(),
                    Forms\Components\Repeater::make('corp_sla_options')
                        ->label('مستويات الاستجابة للأعطال')
                        ->schema([
                            Forms\Components\TextInput::make('label')->label('الاسم')->required()->maxLength(60),
                            Forms\Components\TextInput::make('percent')->label('الزيادة على السعر')
                                ->numeric()->minValue(0)->maxValue(200)->suffix('%')
                                ->helperText('فاضي = المستوى مايظهرش في الحاسبة. اكتب 0 للمستوى الأساسي.'),
                        ])
                        ->columns(2)->reorderable()->addActionLabel('إضافة مستوى')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('corp_note')->label('ملاحظة تحت النتيجة')
                        ->maxLength(200)->columnSpanFull(),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('محتوى الصفحة')->schema([
                    Forms\Components\TextInput::make('corp_seo_title')->label('عنوان جوجل')->required()->maxLength(70),
                    Forms\Components\Textarea::make('corp_seo_description')->label('وصف جوجل')->required()
                        ->rows(2)->maxLength(255)->helperText('المستحسن 150–160 حرف.'),
                    Forms\Components\TextInput::make('corp_eyebrow')->label('السطر الصغير فوق العنوان')->maxLength(80),
                    Forms\Components\TextInput::make('corp_title')->label('العنوان الرئيسي (H1)')->required()->maxLength(120),
                    Forms\Components\Textarea::make('corp_subtitle')->label('الوصف تحت العنوان')->rows(3)->maxLength(400)
                        ->columnSpanFull(),
                    Forms\Components\FileUpload::make('corp_cover')
                        ->label('صورة الغلاف (اختياري)')
                        ->image()->disk('corporate')->visibility('public')->maxSize(5120)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->saveUploadedFileUsing(fn ($file) => \App\Support\ImageUploads::storeWebp($file, 'corporate'))
                        ->imagePreviewHeight('120')
                        ->helperText('بتظهر جنب العنوان بنسبة 16:9. لو فاضية مفيش صورة.')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('corp_cover_alt')
                        ->label('النص البديل للصورة (alt)')->maxLength(125)->columnSpanFull()
                        ->helperText('وصف قصير للصورة بيقراه جوجل وقارئات الشاشة للمكفوفين. لو فاضي بيتحط العنوان الرئيسي (H1).'),
                    Forms\Components\Repeater::make('corp_trust')->label('نقاط الثقة تحت العنوان')
                        ->simple(Forms\Components\TextInput::make('text')->required()->maxLength(80))
                        ->reorderable()->addActionLabel('إضافة نقطة')->columnSpanFull(),
                    Forms\Components\Repeater::make('corp_features')->label('ليه إحنا (المميزات)')
                        ->schema([
                            Forms\Components\TextInput::make('title')->label('العنوان')->required()->maxLength(80),
                            Forms\Components\Textarea::make('text')->label('الشرح')->required()->rows(2)->maxLength(400),
                        ])
                        ->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                        ->addActionLabel('إضافة ميزة')->columnSpanFull(),
                    Forms\Components\Repeater::make('corp_sectors')->label('القطاعات اللي بنخدمها')
                        ->simple(Forms\Components\TextInput::make('text')->required()->maxLength(120))
                        ->reorderable()->addActionLabel('إضافة قطاع')->columnSpanFull(),
                    Forms\Components\Textarea::make('corp_coverage')->label('نطاق التغطية')->rows(2)->maxLength(400)
                        ->columnSpanFull(),
                    Forms\Components\Repeater::make('corp_steps')->label('خطوات التعاقد')
                        ->schema([
                            Forms\Components\TextInput::make('title')->label('الخطوة')->required()->maxLength(80),
                            Forms\Components\Textarea::make('text')->label('الشرح')->required()->rows(2)->maxLength(300),
                        ])
                        ->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                        ->addActionLabel('إضافة خطوة')->columnSpanFull(),
                    Forms\Components\TextInput::make('corp_quote_title')->label('عنوان فورم طلب العرض')->maxLength(100),
                    Forms\Components\TextInput::make('corp_quote_sub')->label('الوصف تحت عنوان الفورم')->maxLength(200),
                    Forms\Components\TextInput::make('corp_booking_service')->label('اسم الخدمة في جدول الحجوزات')
                        ->maxLength(80)->helperText('بيظهر في عمود «الخدمة» لطلبات الشركات.'),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('الأسئلة الشائعة')->schema([
                    Forms\Components\Repeater::make('corp_faqs')->hiddenLabel()
                        ->schema([
                            Forms\Components\TextInput::make('q')->label('السؤال')->required()->maxLength(200),
                            Forms\Components\Textarea::make('a')->label('الإجابة')->required()->rows(3)->maxLength(1000),
                        ])
                        ->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['q'] ?? null)
                        ->addActionLabel('إضافة سؤال')
                        ->helperText('بتظهر في آخر الصفحة وفي نتائج جوجل كأسئلة شائعة.'),
                ]),

                Forms\Components\Tabs\Tab::make('التتبع')->schema([
                    Forms\Components\TextInput::make('corp_ads_quote_label')
                        ->label('Label تحويل Google Ads لطلب عرض السعر (اختياري)')->maxLength(100)
                        ->helperText('من Google Ads ← التحويلات. لما يتملي، كل طلب عرض سعر بيتسجل تحويل. الحدثين b2b_calculator_used وb2b_quote_submitted بيتبعتوا لـ GTM/GA4 في كل الأحوال.'),
                ]),
            ]),
        ];
    }
}
