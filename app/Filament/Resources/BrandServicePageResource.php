<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BrandServicePageResource\Pages;
use App\Models\Brand;
use App\Models\BrandServicePage;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BrandServicePageResource extends Resource
{
    protected static ?string $model = BrandServicePage::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-group';

    protected static ?string $navigationGroup = 'المحتوى';

    protected static ?string $navigationLabel = 'صفحات (ماركة × خدمة)';

    protected static ?string $modelLabel = 'صفحة ماركة × خدمة';

    protected static ?string $pluralModelLabel = 'صفحات (ماركة × خدمة)';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('الماركة والخدمة')
                ->description('المسار: /brands/{ماركة}/{خدمة}. الزوج (ماركة × خدمة) لازم يكون فريد.')
                ->schema([
                    Forms\Components\Select::make('brand_id')->label('الماركة')->required()
                        ->options(fn () => Brand::query()->orderBy('name_ar')->pluck('name_ar', 'id'))
                        ->searchable()->preload(),
                    Forms\Components\Select::make('service_id')->label('الخدمة')->required()
                        ->options(fn () => Service::query()->orderBy('name_ar')->pluck('name_ar', 'id'))
                        ->searchable()->preload(),
                ])->columns(2),

            Forms\Components\Section::make('المحتوى الأساسي')
                ->description('الصفحة ماتتنشرش غير لما العنوان والمقدمة والأعطال والأعراض والخطوات والأسئلة يكونوا متملّيين.')
                ->schema([
                    Forms\Components\TextInput::make('h1')->label('العنوان (H1)')->required()->maxLength(255)->columnSpanFull(),
                    Forms\Components\FileUpload::make('image')
                        ->label('صورة الصفحة (اختياري)')
                        ->image()->disk('brand-services')->visibility('public')->maxSize(6144)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->saveUploadedFileUsing(fn ($file) => \App\Support\ImageUploads::storeWebp($file, 'brand-services'))
                        ->imagePreviewHeight('120')
                        ->helperText('بتظهر تحت العنوان بنسبة 16:9. لو فاضية مفيش صورة.')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('image_alt')
                        ->label('نص بديل للصورة')->maxLength(255)->columnSpanFull()
                        ->helperText('وصف قصير للصورة. لو فاضي بيتحط عنوان الصفحة (H1).'),
                    Forms\Components\MarkdownEditor::make('intro')->label('المقدمة (أول فقرة)')
                        ->columnSpanFull()->disableToolbarButtons(['attachFiles']),
                ]),

            Forms\Components\Section::make('المحتوى المنظّم')
                ->schema([
                    Forms\Components\TagsInput::make('common_faults')->label('الأعطال الشائعة')->columnSpanFull()
                        ->helperText('لينك داخلي جوه العطل: اكتبه [نص العطل](/blog/slug). أي لينك برّه الموقع بيظهر نص عادي.'),
                    Forms\Components\TagsInput::make('symptoms')->label('الأعراض')->columnSpanFull(),
                    Forms\Components\Repeater::make('steps')->label('إزاي بنشتغل (الخطوات)')
                        ->schema([
                            Forms\Components\TextInput::make('title')->label('عنوان الخطوة')->required(),
                            Forms\Components\Textarea::make('desc')->label('الوصف')->rows(2)->required(),
                        ])
                        ->reorderable()->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                        ->addActionLabel('إضافة خطوة')->columnSpanFull(),
                    Forms\Components\Repeater::make('faqs')->label('الأسئلة الشائعة')
                        ->schema([
                            Forms\Components\TextInput::make('q')->label('السؤال')->required(),
                            Forms\Components\Textarea::make('a')->label('الإجابة')->rows(2)->required(),
                        ])
                        ->reorderable()->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['q'] ?? null)
                        ->addActionLabel('إضافة سؤال')->columnSpanFull(),
                ]),

            Forms\Components\Section::make('السعر والمدة (يملأها صاحب الموقع)')
                ->description('اختياريان ومبيمنعوش النشر. سيبهم فاضيين لحد ما تحدّد تقدير مناسب.')
                ->schema([
                    Forms\Components\TextInput::make('price_note')->label('ملاحظة السعر')->maxLength(255),
                    Forms\Components\TextInput::make('duration_note')->label('ملاحظة المدة')->maxLength(255),
                ])->columns(2),

            Forms\Components\Section::make('SEO (اختياري)')->collapsed()->schema([
                Forms\Components\TextInput::make('seo_title')->label('عنوان SEO')->maxLength(70),
                \App\Filament\Support\SeoFields::description(),
            ])->columns(1),

            \App\Filament\Support\ReviewFields::section(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('brand.name_ar')->label('الماركة')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('service.name_ar')->label('الخدمة')->searchable(),
                Tables\Columns\TextColumn::make('content_status')->label('المراجعة')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => BrandServicePage::reviewStatusLabels()[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        BrandServicePage::STATUS_READY => 'success',
                        BrandServicePage::STATUS_NEEDS_REVIEW => 'warning',
                        default => 'gray',
                    })->sortable(),
                Tables\Columns\IconColumn::make('is_published')->label('منشور')->boolean()->sortable(),
            ])
            ->defaultSort('brand_id')
            ->filters([
                Tables\Filters\SelectFilter::make('content_status')->label('حالة المراجعة')
                    ->options(BrandServicePage::reviewStatusLabels()),
                Tables\Filters\TernaryFilter::make('is_published')->label('حالة النشر')
                    ->placeholder('الكل')->trueLabel('منشور')->falseLabel('مسوّدة'),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBrandServicePages::route('/'),
            'create' => Pages\CreateBrandServicePage::route('/create'),
            'edit' => Pages\EditBrandServicePage::route('/{record}/edit'),
        ];
    }
}
