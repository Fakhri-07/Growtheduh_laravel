<?php

namespace App\Filament\Resources\Membership;

use App\Filament\Resources\Membership\MembershipActivityLogResource\Pages;
use App\Models\MembershipActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Read-only audit trail of membership changes. */
class MembershipActivityLogResource extends Resource
{
    protected static ?string $model = MembershipActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Membership';

    protected static ?string $navigationLabel = 'Log aktivitas';

    protected static ?string $modelLabel = 'log';

    protected static ?string $pluralModelLabel = 'log aktivitas membership';

    protected static ?int $navigationSort = 5;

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
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['patient', 'admin']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y H:i')->sortable(),
                TextColumn::make('patient.name')->label('Pasien')->description(fn (MembershipActivityLog $r) => $r->patient?->email)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('patient', fn (Builder $p) => $p
                        ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))),
                TextColumn::make('action')->label('Aksi')->badge(),
                TextColumn::make('description')->label('Keterangan')->wrap()->limit(160),
                TextColumn::make('admin.name')->label('Admin')->placeholder('Sistem / pasien'),
            ])
            ->filters([
                SelectFilter::make('action')->label('Aksi')->options(fn () => MembershipActivityLog::query()->distinct()->orderBy('action')->pluck('action', 'action')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMembershipActivityLogs::route('/')];
    }
}
