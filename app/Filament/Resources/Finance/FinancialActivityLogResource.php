<?php

namespace App\Filament\Resources\Finance;

use App\Filament\Resources\Finance\FinancialActivityLogResource\Pages\ListFinancialActivityLogs;
use App\Models\FinancialActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Read-only audit trail: prices, tax, revenue rules, contact settings, booking admin actions. */
class FinancialActivityLogResource extends Resource
{
    protected static ?string $model = FinancialActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Konseling & Keuangan';

    protected static ?string $navigationLabel = 'Log keuangan';

    protected static ?string $modelLabel = 'log';

    protected static ?string $pluralModelLabel = 'log keuangan & booking';

    protected static ?int $navigationSort = 6;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $json = fn ($state) => $state ? json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('admin'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H:i')->sortable(),
                TextColumn::make('action')->label('Aksi')->badge()->searchable(),
                TextColumn::make('description')->label('Keterangan')->wrap()->limit(140)->searchable(),
                TextColumn::make('previous_values')->label('Sebelum')->formatStateUsing($json)->limit(60)->toggleable(),
                TextColumn::make('new_values')->label('Sesudah')->formatStateUsing($json)->limit(60)->toggleable(),
                TextColumn::make('admin.name')->label('Oleh')->placeholder('Sistem'),
            ])
            ->filters([
                SelectFilter::make('action')->label('Aksi')->options(fn () => FinancialActivityLog::query()->distinct()->orderBy('action')->pluck('action', 'action')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListFinancialActivityLogs::route('/')];
    }
}
