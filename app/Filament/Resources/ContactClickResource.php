<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\AdminOnly;
use App\Filament\Resources\ContactClickResource\Pages;
use App\Filament\Resources\VisitResource;
use App\Models\ContactClick;
use App\Models\Visit;
use App\Support\VisitAttribution;
use Filament\Resources\Resource;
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
                    ->formatStateUsing(fn ($s) => $s === 'call' ? 'اتصال' : 'واتساب')
                    ->color(fn ($s) => $s === 'call' ? 'success' : 'primary'),
                Tables\Columns\TextColumn::make('ip')->label('IP')->copyable()->searchable(),
                Tables\Columns\TextColumn::make('source')->label('جه منين')->badge()
                    ->state(fn (ContactClick $r) => Visit::SOURCE_LABELS[$source($r)['type']] ?? $source($r)['type'])
                    ->description(fn (ContactClick $r) => $source($r)['name'])
                    ->color(fn (ContactClick $r) => VisitResource::sourceColor($source($r)['type'])),
                Tables\Columns\TextColumn::make('path')->label('الصفحة')->limit(50)->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->label('النوع')
                    ->options(['call' => 'اتصال', 'whatsapp' => 'واتساب']),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListContactClicks::route('/')];
    }
}
