<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ManagesSettings;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms;
use Filament\Pages\Page;

/**
 * إعدادات الموقع العامة: بيانات الشركة + SEO وأكواد التتبع.
 * أدمن فقط. القيم بتتخزّن في جدول settings وبتظهر على الموقع فوراً.
 */
class ManageSiteSettings extends Page implements HasForms
{
    use ManagesSettings;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'إعدادات الموقع';

    protected static ?string $title = 'إعدادات الموقع';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.settings';

    protected function keyGroups(): array
    {
        return [
            'name' => 'company',
            'tagline' => 'company',
            'logo_text' => 'company',
            'areas_label' => 'company',
            'phone' => 'company',
            'phone_tel' => 'company',
            'whatsapp' => 'company',
            'email' => 'company',
            'order_notify_email' => 'company',
            'order_notify_whatsapp' => 'company',
            'working_hours' => 'company',
            'experience_years' => 'company',
            'technicians_count' => 'company',
            'assistants_count' => 'company',
            'social_links' => 'company',
            'opening_hours' => 'company',
            'price_range' => 'company',
            'logo' => 'company',
            'business_image' => 'company',
            'address_street' => 'company',
            'address_locality' => 'company',
            'address_region' => 'company',
            'address_postal' => 'company',
            'author_name' => 'company',
            'author_role' => 'company',
            'author_url' => 'company',
            'warranty_months' => 'warranty',
            'warranty_scope' => 'warranty',
            'warranty_exclusions' => 'warranty',
            'warranty_details' => 'warranty',
            'warranty_faqs' => 'warranty',
            'default_og_image' => 'seo',
            'twitter_handle' => 'seo',
            'google_ads_id' => 'seo',
            'google_ads_call_label' => 'seo',
            'google_ads_whatsapp_label' => 'seo',
            'hub_link_lead' => 'seo',
            'hub_link_text' => 'seo',
            'hub_link_url' => 'seo',
            'service_cross_links' => 'seo',
            'ga4_id' => 'seo',
            'gtm_id' => 'seo',
            'meta_pixel_id' => 'seo',
            'custom_head' => 'seo',
            'bing_site_verification' => 'seo',
            'indexnow_enabled' => 'seo',
            'ac_calc_btu_per_m2' => 'calculator',
            'ac_calc_sizes' => 'calculator',
            'ac_calc_seo_description' => 'calculator',
            'ac_calc_faqs' => 'calculator',
            'footer_year' => 'company',
            'footer_copyright' => 'company',
            'search_label' => 'search',
            'search_placeholder' => 'search',
            'search_page_title' => 'search',
            'search_prompt_text' => 'search',
            'search_results_text' => 'search',
            'search_all_label' => 'search',
            'search_empty_title' => 'search',
            'search_empty_text' => 'search',
            'search_book_label' => 'search',
            'search_whatsapp_label' => 'search',
            'search_error_text' => 'search',
            'search_popular_title' => 'search',
            'search_popular' => 'search',
            'search_type_service' => 'search',
            'search_type_area' => 'search',
            'search_type_brand' => 'search',
            'search_type_post' => 'search',
            'search_type_area_service' => 'search',
            'search_type_brand_service' => 'search',
            'search_type_page' => 'search',
            'search_synonyms' => 'search',
        ];
    }

    protected function schemaComponents(): array
    {
        return [
            Forms\Components\Tabs::make()->tabs([
                Forms\Components\Tabs\Tab::make('بيانات الشركة')->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('اسم الموقع')->required()->maxLength(255),
                    Forms\Components\TextInput::make('logo_text')
                        ->label('الاسم جنب اللوجو')->maxLength(60)
                        ->helperText('بيظهر في الهيدر والفوتر (مثلاً «خدماتي للتكييفات»). لو فاضي بيظهر اسم الموقع.'),
                    Forms\Components\TextInput::make('tagline')
                        ->label('الشعار النصي / وصف قصير')->maxLength(255),
                    Forms\Components\TextInput::make('areas_label')
                        ->label('نطاق الخدمة (نص عام)')->maxLength(255)
                        ->helperText('مثال: القاهرة الكبرى'),
                    Forms\Components\TextInput::make('phone')
                        ->label('رقم التليفون الظاهر')->maxLength(30),
                    Forms\Components\TextInput::make('phone_tel')
                        ->label('رقم الاتصال (صيغة دولية)')->maxLength(30)
                        ->helperText('مثال: +201000000000 — بيستخدم في زرار الاتصال.'),
                    Forms\Components\TextInput::make('whatsapp')
                        ->label('واتساب (دولي بدون +)')->maxLength(30)
                        ->helperText('مثال: 201000000000 — لرابط wa.me'),
                    Forms\Components\TextInput::make('email')
                        ->label('البريد الإلكتروني (اختياري)')->email()->maxLength(255),
                    Forms\Components\Textarea::make('working_hours')
                        ->label('ساعات العمل (اختياري)')->rows(2)
                        ->helperText('بيظهر في الفوتر لو متملّي.'),
                    Forms\Components\TextInput::make('experience_years')
                        ->label('سنوات الخبرة')->numeric()->minValue(1)->maxValue(80)
                        ->helperText('بتظهر في صفحة «أعمالنا» و«مين إحنا» (مثلاً 15).'),
                    Forms\Components\TextInput::make('technicians_count')
                        ->label('عدد الفنيين')->numeric()->minValue(0)->maxValue(1000)
                        ->helperText('بيظهر في صفحة «مين إحنا». سيبه فاضي لو مش عايز تذكره.'),
                    Forms\Components\TextInput::make('assistants_count')
                        ->label('عدد المساعدين')->numeric()->minValue(0)->maxValue(1000)
                        ->helperText('بيظهر في صفحة «مين إحنا». سيبه فاضي لو مش عايز تذكره.'),
                    Forms\Components\TextInput::make('order_notify_email')
                        ->label('إيميل إشعارات الطلبات (اختياري)')->email()->maxLength(255)
                        ->helperText('يتبعتله إيميل بكل طلب جديد من المتجر. سيبه فاضي لو مش عايز.'),
                    Forms\Components\TextInput::make('order_notify_whatsapp')
                        ->label('واتساب إشعارات الطلبات (اختياري)')->maxLength(30)
                        ->helperText('دولي بدون + — لرابط الواتساب الجاهز في لوحة الطلبات. فاضي = رقم الواتساب العام.'),
                    Forms\Components\Repeater::make('social_links')
                        ->label('روابط السوشيال ميديا (اختياري)')
                        ->schema([
                            Forms\Components\TextInput::make('label')->label('الاسم')->required()
                                ->placeholder('فيسبوك / إنستجرام ...'),
                            Forms\Components\TextInput::make('url')->label('الرابط')->url()->required(),
                        ])
                        ->columns(2)
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                        ->addActionLabel('إضافة رابط')
                        ->default([]),
                    Forms\Components\TextInput::make('footer_year')
                        ->label('سنة حقوق النشر في الفوتر')->numeric()->integer()->minValue(1000)->maxValue(9999)
                        ->helperText('4 أرقام. لو فاضية بيظهر رقم السنة الحالية تلقائياً.'),
                    Forms\Components\TextInput::make('footer_copyright')
                        ->label('نص حقوق النشر (بعد السنة)')->maxLength(150)
                        ->helperText('مثال: خدماتي — جميع الحقوق محفوظة.'),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('بيانات النشاط (Schema)')->schema([
                    Forms\Components\Placeholder::make('business_data_hint')
                        ->label('')
                        ->content('البيانات دي بتروح لمحركات البحث والذكاء الاصطناعي في كارت النشاط (HVACBusiness). أي حقل تسيبه فاضي مابيتطبعش خالص — فمتحطش قيم تقريبية.')
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('price_range')
                        ->label('نطاق الأسعار (اختياري)')->maxLength(50)
                        ->helperText('مثال: ٢٠٠–١٥٠٠ ج — بيظهر كـ priceRange في نتايج البحث.'),
                    Forms\Components\TextInput::make('logo')
                        ->label('لوجو الشركة (اختياري)')->maxLength(255)
                        ->helperText('مسار داخل public أو رابط كامل، مثال: images/logo.png'),
                    Forms\Components\TextInput::make('business_image')
                        ->label('صورة النشاط (اختياري)')->maxLength(255)
                        ->helperText('صورة بتمثّل الشغل. فاضي = بتستخدم صورة المشاركة الافتراضية.'),

                    Forms\Components\Repeater::make('opening_hours')
                        ->label('مواعيد العمل المنظّمة (اختياري)')
                        ->schema([
                            Forms\Components\CheckboxList::make('days')
                                ->label('الأيام')
                                ->options([
                                    'Saturday'  => 'السبت',
                                    'Sunday'    => 'الأحد',
                                    'Monday'    => 'الاتنين',
                                    'Tuesday'   => 'التلات',
                                    'Wednesday' => 'الأربع',
                                    'Thursday'  => 'الخميس',
                                    'Friday'    => 'الجمعة',
                                ])
                                ->columns(4)
                                ->columnSpanFull(),
                            Forms\Components\TimePicker::make('opens')->label('من')->seconds(false),
                            Forms\Components\TimePicker::make('closes')->label('لحد')->seconds(false),
                        ])
                        ->columns(2)
                        ->collapsible()
                        ->addActionLabel('إضافة مواعيد')
                        ->default([])
                        ->helperText('السطر مابيتحسبش غير لو فيه يوم واحد على الأقل + ساعة فتح + ساعة قفل.')
                        ->columnSpanFull(),

                    Forms\Components\Placeholder::make('address_hint')
                        ->label('')
                        ->content('العنوان اختياري: سيبه فاضي لو الشغل كله عند العميل (نشاط بيخدم مناطق — Service-Area Business). لو حطيت المدينة بس بيتطبع عنوان مختصر.')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('address_street')
                        ->label('الشارع / المبنى (اختياري)')->maxLength(255),
                    Forms\Components\TextInput::make('address_locality')
                        ->label('المدينة / الحي (اختياري)')->maxLength(120)
                        ->helperText('من غير المدينة العنوان كله مابيتطبعش.'),
                    Forms\Components\TextInput::make('address_region')
                        ->label('المحافظة (اختياري)')->maxLength(120),
                    Forms\Components\TextInput::make('address_postal')
                        ->label('الرمز البريدي (اختياري)')->maxLength(20),

                    Forms\Components\Placeholder::make('author_hint')
                        ->label('')
                        ->content('الكاتب المسؤول عن المحتوى التقني: اسم بشري حقيقي بيقوّي ثقة جوجل والذكاء الاصطناعي في المقالات. فاضي = الكاتب بيفضل الشركة نفسها.')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('author_name')
                        ->label('اسم الكاتب / المحرّر الفني (اختياري)')->maxLength(120),
                    Forms\Components\TextInput::make('author_role')
                        ->label('صفته (اختياري)')->maxLength(120)
                        ->helperText('مثال: فني تكييفات ومشرف صيانة — خبرة 15 سنة'),
                    Forms\Components\TextInput::make('author_url')
                        ->label('صفحة تعريف الكاتب (اختياري)')->maxLength(255)
                        ->helperText('رابط داخلي أو خارجي يعرّف بيه، مثال: /about'),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('SEO والتتبع')->schema([
                    Forms\Components\TextInput::make('default_og_image')
                        ->label('صورة المشاركة الافتراضية (OG)')->maxLength(255)
                        ->helperText('مسار داخل public، مثال: images/og-image.png'),
                    Forms\Components\TextInput::make('twitter_handle')
                        ->label('حساب تويتر/إكس (اختياري)')->maxLength(255)
                        ->helperText('بصيغة @handle'),
                    Forms\Components\TextInput::make('hub_link_lead')
                        ->label('جملة قبل رابط الصفحة الأساسية')->maxLength(150)
                        ->helperText('بتظهر في الرئيسية وصفحات المناطق والماركات. سيب النص أو الرابط فاضي عشان تخفيه.'),
                    Forms\Components\TextInput::make('hub_link_text')
                        ->label('نص رابط الصفحة الأساسية')->maxLength(100)
                        ->helperText('الكلمة اللي عايز تتصدّر بيها، مثال: صيانة تكييفات ومكيفات'),
                    Forms\Components\TextInput::make('hub_link_url')
                        ->label('رابط الصفحة الأساسية')->maxLength(255)
                        ->helperText('رابط داخلي يبدأ بـ / ، مثال: /services/ac-maintenance'),
                    Forms\Components\Repeater::make('service_cross_links')
                        ->label('صناديق «خدمة قريبة» بين الخدمات')
                        ->schema([
                            Forms\Components\Select::make('from')->label('في صفحات خدمة')->required()
                                ->options(fn () => \App\Models\Service::query()->orderBy('name_ar')->pluck('name_ar', 'slug')->all())
                                ->searchable(),
                            Forms\Components\Select::make('to')->label('يودّي على خدمة')->required()
                                ->options(fn () => \App\Models\Service::query()->orderBy('name_ar')->pluck('name_ar', 'slug')->all())
                                ->searchable(),
                            Forms\Components\TextInput::make('lead')->label('السؤال')->maxLength(80)
                                ->placeholder('بتعزّل وعندك تكييف قديم؟'),
                            Forms\Components\TextInput::make('text')->label('نص الزرار')->required()->maxLength(60)
                                ->placeholder('فك وتركيب تكييف'),
                            Forms\Components\TextInput::make('sub')->label('سطر توضيح (اختياري)')->maxLength(160)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)->reorderable()->collapsible()
                        ->itemLabel(fn (array $state): ?string => filled($state['text'] ?? null) ? ($state['from'] ?? '') . ' ← ' . $state['text'] : null)
                        ->addActionLabel('إضافة صندوق')
                        ->helperText('بيظهر في صفحة الخدمة الأولى وصفحات (المنطقة/الماركة × الخدمة) والمقالات بتاعتها، ولينكه بيروح لنفس المنطقة أو الماركة لو ليها صفحة للخدمة التانية.')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('ga4_id')
                        ->label('Google Analytics 4 (اختياري)')->maxLength(50)
                        ->helperText('مثال: G-XXXXXXX'),
                    Forms\Components\TextInput::make('google_ads_id')
                        ->label('Google Ads — معرّف الوسم (اختياري)')->maxLength(50)
                        ->helperText('مثال: AW-18548697970'),
                    Forms\Components\TextInput::make('google_ads_call_label')
                        ->label('Google Ads — label تحويل الضغط على رقم التليفون (اختياري)')->maxLength(100)
                        ->helperText('الجزء اللي بعد «/» في send_to. فاضي = بيتبعت حدث phone_call_click بس.'),
                    Forms\Components\TextInput::make('google_ads_whatsapp_label')
                        ->label('Google Ads — label تحويل الضغط على واتساب (اختياري)')->maxLength(100),
                    Forms\Components\TextInput::make('gtm_id')
                        ->label('Google Tag Manager (اختياري)')->maxLength(50)
                        ->helperText('مثال: GTM-XXXXXXX'),
                    Forms\Components\TextInput::make('meta_pixel_id')
                        ->label('Meta Pixel ID (اختياري)')->maxLength(50),
                    Forms\Components\Textarea::make('custom_head')
                        ->label('كود إضافي للـ <head> (اختياري)')->rows(4)
                        ->helperText('كود يتحقن داخل <head>. للأدمن الموثوق فقط.'),
                    Forms\Components\TextInput::make('bing_site_verification')
                        ->label('Bing Webmaster — كود التحقق (اختياري)')->maxLength(100)
                        ->regex('/^[A-Za-z0-9]*$/')
                        ->helperText('قيمة content من وسم msvalidate.01 في Bing Webmaster Tools (الحروف والأرقام بس).'),
                    Forms\Components\Toggle::make('indexnow_enabled')
                        ->label('IndexNow مفعّل')->inline(false)
                        ->helperText('أي صفحة منشورة تتضاف أو تتعدّل أو تتشال بتتبلّغ لـ Bing وباقي محركات IndexNow تلقائياً.'),
                    Forms\Components\Placeholder::make('indexnow_info')
                        ->label('IndexNow — المفتاح وآخر إرسال')
                        ->content(fn () => \App\Support\IndexNow::key() === ''
                            ? 'لسه مفيش مفتاح.'
                            : 'ملف المفتاح: /' . \App\Support\IndexNow::key() . '.txt — آخر إرسال: ' . ((string) \App\Support\Settings::get('indexnow_last') ?: 'لسه مفيش'))
                        ->columnSpanFull(),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('حاسبة التكييف')->schema([
                    Forms\Components\Placeholder::make('ac_calc_hint')
                        ->label('')
                        ->content('القدرات اللي الحاسبة (/ac-calculator) بتقترحها وجدول «الدليل السريع» في نفس الصفحة. خلّيها مطابقة لسلم أسعار التركيب والشحن — أي قدرة مش هنا مش هتطلع للزائر.')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('ac_calc_btu_per_m2')
                        ->label('الحِمل لكل متر مربع (BTU)')->numeric()->minValue(300)->maxValue(2000)
                        ->helperText('لغرفة بسقف 2.8م وتعرّض عادي. الافتراضي 800.'),
                    Forms\Components\Repeater::make('ac_calc_sizes')
                        ->label('القدرات المتاحة')
                        ->schema([
                            Forms\Components\TextInput::make('hp')->label('القدرة (حصان)')->required()->maxLength(10)
                                ->placeholder('1.5'),
                            Forms\Components\TextInput::make('btu')->label('BTU')->numeric()->required()
                                ->minValue(5000)->maxValue(200000)->placeholder('12000'),
                        ])
                        ->columns(2)
                        ->reorderable()
                        ->itemLabel(fn (array $state): ?string => filled($state['hp'] ?? null) ? $state['hp'] . ' حصان' : null)
                        ->addActionLabel('إضافة قدرة')
                        ->helperText('بتترتّب تلقائياً من الأصغر للأكبر. لو القايمة فاضية بترجع للقيم الافتراضية (1.5 / 2.25 / 3 / 5 حصان).')
                        ->columnSpanFull(),
                    Forms\Components\Textarea::make('ac_calc_seo_description')
                        ->label('وصف صفحة الحاسبة في جوجل')->rows(3)->maxLength(160)
                        ->helperText('بيظهر في نتايج البحث وعند مشاركة /ac-calculator. لو فاضي بيرجع للوصف الأصلي.')
                        ->columnSpanFull(),
                    Forms\Components\Repeater::make('ac_calc_faqs')
                        ->label('أسئلة وأجوبة تحت الحاسبة')
                        ->schema([
                            Forms\Components\TextInput::make('question')->label('السؤال')->required()->maxLength(200),
                            Forms\Components\Textarea::make('answer')->label('الإجابة')->required()->rows(3)->maxLength(1000),
                        ])
                        ->reorderable()->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                        ->addActionLabel('إضافة سؤال')
                        ->default([])
                        ->helperText('بتظهر تحت الحاسبة وفي نتايج جوجل كأسئلة شائعة (FAQPage). لو فاضية مابيظهرش القسم.')
                        ->columnSpanFull(),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('البحث')->schema([
                    Forms\Components\TextInput::make('search_label')
                        ->label('اسم زرار البحث')->required()->maxLength(30),
                    Forms\Components\TextInput::make('search_placeholder')
                        ->label('النص جوه خانة البحث')->required()->maxLength(120),
                    Forms\Components\TextInput::make('search_page_title')
                        ->label('عنوان صفحة البحث')->required()->maxLength(120),
                    Forms\Components\TextInput::make('search_prompt_text')
                        ->label('النص قبل ما الزائر يكتب')->required()->maxLength(255),
                    Forms\Components\TextInput::make('search_results_text')
                        ->label('سطر عدد النتايج')->required()->maxLength(120)
                        ->helperText(':count = العدد، :q = كلام الزائر.'),
                    Forms\Components\TextInput::make('search_all_label')
                        ->label('لينك كل النتايج')->required()->maxLength(40),
                    Forms\Components\TextInput::make('search_empty_title')
                        ->label('عنوان مفيش نتايج')->required()->maxLength(120)
                        ->helperText(':q = كلام الزائر.'),
                    Forms\Components\TextInput::make('search_empty_text')
                        ->label('نص مفيش نتايج')->required()->maxLength(255),
                    Forms\Components\TextInput::make('search_book_label')
                        ->label('زرار الحجز')->required()->maxLength(40),
                    Forms\Components\TextInput::make('search_whatsapp_label')
                        ->label('زرار الواتساب')->required()->maxLength(40),
                    Forms\Components\TextInput::make('search_error_text')
                        ->label('نص تعطّل الاقتراحات')->required()->maxLength(255),
                    Forms\Components\TextInput::make('search_popular_title')
                        ->label('عنوان الكلمات المقترحة')->required()->maxLength(60),
                    Forms\Components\TagsInput::make('search_popular')
                        ->label('كلمات مقترحة')
                        ->helperText('بتظهر كأزرار قبل ما الزائر يكتب. اكتب الكلمة ودوس Enter. لو فاضية القسم بيختفي.')
                        ->columnSpanFull(),
                    Forms\Components\Fieldset::make('اسم نوع النتيجة')->schema([
                        Forms\Components\TextInput::make('search_type_service')
                            ->label('الخدمات')->required()->maxLength(40),
                        Forms\Components\TextInput::make('search_type_area')
                            ->label('المناطق')->required()->maxLength(40),
                        Forms\Components\TextInput::make('search_type_brand')
                            ->label('الماركات')->required()->maxLength(40),
                        Forms\Components\TextInput::make('search_type_post')
                            ->label('المقالات')->required()->maxLength(40),
                        Forms\Components\TextInput::make('search_type_area_service')
                            ->label('منطقة × خدمة')->required()->maxLength(40),
                        Forms\Components\TextInput::make('search_type_brand_service')
                            ->label('ماركة × خدمة')->required()->maxLength(40),
                        Forms\Components\TextInput::make('search_type_page')
                            ->label('الصفحات الثابتة')->required()->maxLength(40),
                    ])->columns(3),
                    Forms\Components\Repeater::make('search_synonyms')
                        ->label('كلمات بمعنى واحد')
                        ->schema([
                            Forms\Components\TextInput::make('words')->label('الكلمات (بينهم فاصلة)')->required()->maxLength(255),
                        ])
                        ->reorderable(false)
                        ->defaultItems(0)
                        ->addActionLabel('إضافة مجموعة')
                        ->helperText('اللي يكتب أي كلمة في المجموعة يلاقي نتايج الباقي. كل كلمة لوحدها من غير مسافات.')
                        ->columnSpanFull(),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('الضمان')->schema([
                    Forms\Components\Placeholder::make('warranty_hint')
                        ->label('')
                        ->content('بادج وقسم الضمان بيظهروا في صفحات الخدمات و/warranty بس لو «نطاق الضمان» و«استثناءات الضمان» متملّيين.')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('warranty_months')
                        ->label('مدة الضمان (شهور)')->numeric()->minValue(0)->maxValue(120)
                        ->helperText('بتظهر في البادج، مثال: ضمان 6 شهور.'),
                    Forms\Components\Textarea::make('warranty_scope')
                        ->label('نطاق الضمان')->rows(3)
                        ->helperText('مثال: ضمان على الشغل والقطع اللي بنركّبها.'),
                    Forms\Components\Textarea::make('warranty_exclusions')
                        ->label('استثناءات الضمان')->rows(3)
                        ->helperText('مثال: مبيشملش الأعطال الناتجة عن سوء الاستخدام أو عبث طرف تاني.'),
                    Forms\Components\Textarea::make('warranty_details')
                        ->label('تفاصيل إضافية لصفحة الضمان (Markdown)')->rows(14)
                        ->helperText('بتظهر في /warranty تحت النطاق والاستثناءات. تقدر تستخدم عناوين ## وقوايم وجداول. اختياري.'),
                    Forms\Components\Repeater::make('warranty_faqs')
                        ->label('أسئلة شائعة عن الضمان')
                        ->schema([
                            Forms\Components\TextInput::make('q')->label('السؤال')->required()->maxLength(200),
                            Forms\Components\Textarea::make('a')->label('الإجابة')->required()->rows(3),
                        ])
                        ->itemLabel(fn (array $state): ?string => $state['q'] ?? null)
                        ->collapsible()
                        ->addActionLabel('إضافة سؤال')
                        ->helperText('بتظهر في آخر صفحة /warranty وفي نتائج جوجل كأسئلة شائعة. اختياري.')
                        ->columnSpanFull(),
                ])->columns(1),
            ])->columnSpanFull(),
        ];
    }
}
