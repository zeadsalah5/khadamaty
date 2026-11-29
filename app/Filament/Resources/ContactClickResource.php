<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\AdminOnly;
use App\Filament\Resources\ContactClickResource\Pages;
use App\Filament\Resources\VisitResource;
use App\Models\ContactClick;
use App\Models\Visit;
use App\Support\VisitAttribution;
use Filament\Forms;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * سجل ضغطات «اتصل» و«واتساب» (عرض فقط، أدمن فقط): وقت الضغطة، النوع، الـ IP،
 * الصفحة، ومصدر الزائر (إعلان Google / بحث / AI / ...) محسوب من زياراته.
 */
class ContactClickResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = ContactClick::class;

    protected static ?string $navigationIcon = 'heroicon-o-phone-arrow-up-right';

    protected static ?string $navigationGroup = 'التحليلات';

    protected static ?string $navigationLabel = 'المكالمات والواتساب';

    protected static ?string $modelLabel = 'ضغطة تواصل';

    protected static ?string $pluralModelLabel = 'المكالمات والواتساب';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $source = fn (ContactClick $r) => VisitAttribution::forIp($r->ip, $r->created_at);

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('الوقت')
                    ->dateTime('Y-m-d H:i')->sortable(),
                Tables\Columns\TextColumn::make('type')->label('النوع')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'call' ? 'اتصال' : 'واتساب')
                    ->color(fn ($state) => $state === 'call' ? 'success' : 'primary'),
                Tables\Columns\TextColumn::make('ip')->label('IP')->copyable()->searchable(),
                Tables\Columns\TextColumn::make('source')->label('جه منين')->badge()
                    ->state(fn (ContactClick $r) => Visit::SOURCE_LABELS[$source($r)['type']] ?? $source($r)['type'])
                    ->description(fn (ContactClick $r) => $source($r)['name'])
                    ->color(fn (ContactClick $r) => VisitResource::sourceColor($source($r)['type'])),
                Tables\Columns\TextColumn::make('path')->label('الصفحة')->limit(50)->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('period')->label('الفترة')
                    ->options(['today' => 'النهارده', 'yesterday' => 'امبارح', 'week' => 'آخر 7 أيام', 'month' => 'آخر 30 يوم'])
                    ->query(fn (Builder $q, array $data) => match ($data['value'] ?? null) {
                        'today' => $q->whereDate('created_at', today()),
                        'yesterday' => $q->whereDate('created_at', today()->subDay()),
                        'week' => $q->where('created_at', '>=', now()->subDays(7)),
                        'month' => $q->where('created_at', '>=', now()->subDays(30)),
                        default => $q,
                    }),
                Tables\Filters\Filter::make('dates')->label('من تاريخ لتاريخ')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من'),
                        Forms\Components\DatePicker::make('until')->label('لحد'),
                    ])
                    ->query(fn (Builder $q, array $data) => $q
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['from'] ?? null) ? 'من '.$data['from'] : null,
                        ($data['until'] ?? null) ? 'لحد '.$data['until'] : null,
                    ])),
                Tables\Filters\SelectFilter::make('type')->label('النوع')
                    ->options(['call' => 'اتصال', 'whatsapp' => 'واتساب']),
                Tables\Filters\SelectFilter::make('source')->label('جه منين')
                    ->options(['ads' => 'إعلان Google', 'search' => 'محرك بحث', 'ai' => 'أداة AI', 'social' => 'سوشيال ميديا', 'referral' => 'موقع آخر', 'direct' => 'مباشر'])
                    ->query(fn (Builder $q, array $data) => filled($data['value'] ?? null)
                        ? VisitAttribution::scopeSource($q, $data['value']) : $q),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListContactClicks::route('/')];
    }
}
