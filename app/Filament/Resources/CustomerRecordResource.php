<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerRecordResource\Pages;
use App\Models\Area;
use App\Models\CustomerRecord;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * سجل العملاء: الأدمن من /admin (بيشوف كل السجلات)، و«مسجّل العملاء» من /staff (بيشوف اللي سجّله بس).
 */
class CustomerRecordResource extends Resource
{
    protected static ?string $model = CustomerRecord::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'الطلبات';

    protected static ?string $navigationLabel = 'سجل العملاء';

    protected static ?string $modelLabel = 'عميل';

    protected static ?string $pluralModelLabel = 'سجل العملاء';

    protected static ?string $slug = 'customer-records';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->isAdmin() || $u?->isRecorder());
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit($record): bool
    {
        $u = auth()->user();

        return (bool) ($u?->isAdmin() || ($u?->isRecorder() && $record->created_by === $u->id));
    }

    public static function canDelete($record): bool
    {
        return static::canEdit($record);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    /** @return array<string, string> */
    protected static function areaOptions(): array
    {
        $names = Area::query()->published()->orderBy('name_ar')->pluck('name_ar')->all() ?: (array) site('areas', []);

        return array_combine($names, $names);
    }

    /** @return array<string, string> */
    protected static function serviceOptions(): array
    {
        $names = Service::query()->published()->orderBy('name_ar')->pluck('name_ar')->all();

        return array_combine($names, $names);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('بيانات العميل')->schema([
                Forms\Components\TextInput::make('name')->label('الاسم')->required()->maxLength(255),
                Forms\Components\TextInput::make('phone')->label('رقم الموبايل')->tel()->required()
                    ->maxLength(30)->regex('/^[0-9+\s\-]{8,20}$/')
                    ->validationMessages(['regex' => 'اكتب رقم موبايل صحيح.']),
                Forms\Components\Select::make('area')->label('المنطقة')
                    ->options(fn () => static::areaOptions())->searchable()->native(false),
                Forms\Components\Textarea::make('address')->label('العنوان')->required()->rows(2)
                    ->maxLength(1000)->columnSpanFull()
                    ->helperText('الشارع ورقم العمارة والدور والشقة وأي علامة مميزة.'),
            ])->columns(3),

            Forms\Components\Section::make('الزيارة')->schema([
                Forms\Components\DatePicker::make('visit_date')->label('تاريخ الزيارة')
                    ->required()->default(now())->native(false)->displayFormat('d/m/Y'),
                Forms\Components\Select::make('service')->label('الخدمة اللي اتعملت (اختياري)')
                    ->options(fn () => static::serviceOptions())->searchable()->native(false),
                Forms\Components\TextInput::make('devices_count')->label('عدد الأجهزة')
                    ->numeric()->integer()->minValue(1)->maxValue(500),
                Forms\Components\TextInput::make('amount')->label('المبلغ (ج.م)')
                    ->numeric()->minValue(0)->maxValue(10000000)->suffix('ج.م'),
                Forms\Components\Textarea::make('notes')->label('ملاحظات')->rows(3)->maxLength(2000)
                    ->columnSpanFull(),
            ])->columns(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('visit_date')->label('التاريخ')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('الاسم')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('phone')->label('الموبايل')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('area')->label('المنطقة')->badge()->toggleable(),
                Tables\Columns\TextColumn::make('address')->label('العنوان')->searchable()->limit(40)
                    ->tooltip(fn ($record) => $record->address)->toggleable(),
                Tables\Columns\TextColumn::make('service')->label('الخدمة')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('devices_count')->label('الأجهزة')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('amount')->label('المبلغ')->money('EGP')->placeholder('—')
                    ->sortable()->summarize(Tables\Columns\Summarizers\Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('creator.name')->label('سجّله')->toggleable(isToggledHiddenByDefault: true)
                    ->visible(fn () => auth()->user()?->isAdmin()),
            ])
            ->defaultSort('visit_date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('area')->label('المنطقة')->options(fn () => static::areaOptions()),
                Tables\Filters\SelectFilter::make('service')->label('الخدمة')->options(fn () => static::serviceOptions()),
                Tables\Filters\Filter::make('visit_date')->label('الفترة')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من')->native(false),
                        Forms\Components\DatePicker::make('until')->label('لحد')->native(false),
                    ])
                    ->query(fn (Builder $q, array $data) => $q
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('visit_date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('visit_date', '<=', $d))),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->emptyStateHeading('لسه مفيش عملاء متسجّلين')
            ->emptyStateDescription('دوس «عميل جديد» عشان تسجّل أول عميل.');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListCustomerRecords::route('/'),
            'create' => Pages\CreateCustomerRecord::route('/create'),
            'edit'   => Pages\EditCustomerRecord::route('/{record}/edit'),
        ];
    }
}
