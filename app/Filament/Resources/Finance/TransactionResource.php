<?php

namespace App\Filament\Resources\Finance;

use App\Enums\Payments\TransactionStatus;
use App\Enums\Payments\TransactionType;
use App\Filament\Resources\Finance\TransactionResource\Pages\ListTransactions;
use App\Models\Transaction;
use App\Support\Money;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** All transactions — every one is a SIMULATION in this phase (read-only). */
class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Konseling & Keuangan';

    protected static ?string $navigationLabel = 'Transaksi (simulasi)';

    protected static ?string $modelLabel = 'transaksi';

    protected static ?string $pluralModelLabel = 'transaksi';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['patient']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Referensi')->searchable()->copyable()
                    ->description(fn (Transaction $r) => $r->created_at->translatedFormat('j M Y H:i')),
                TextColumn::make('patient.name')->label('Pasien')->description(fn (Transaction $r) => $r->patient?->email)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('patient', fn (Builder $p) => $p
                        ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn (TransactionType $state) => $state->label())
                    ->description(fn (Transaction $r) => $r->description),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => Money::format($state))
                    ->description(fn (Transaction $r) => collect([
                        (float) $r->discount_amount > 0 ? 'diskon '.Money::format($r->discount_amount) : null,
                        (float) $r->tax_amount > 0 ? 'PPN '.Money::format($r->tax_amount).($r->tax_included ? ' (termasuk)' : '') : null,
                    ])->filter()->implode(' · ') ?: null),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (TransactionStatus $state) => $state->label())->color(fn (TransactionStatus $state) => $state->color()),
                IconColumn::make('is_simulated')->label('Simulasi')->boolean()->trueColor('warning'),
                TextColumn::make('paid_at')->label('Dibayar')->dateTime('j M Y H:i')->placeholder('—')->sortable(),
                TextColumn::make('gateway_reference')->label('Ref. gateway')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->label('Jenis')->options(TransactionType::options()),
                SelectFilter::make('status')->label('Status')->options(TransactionStatus::options()),
                SelectFilter::make('user_id')->label('Pasien')->relationship('patient', 'name')->searchable(),
                Filter::make('tanggal')->schema([
                    DatePicker::make('from')->label('Dari tanggal'),
                    DatePicker::make('until')->label('Sampai tanggal'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTransactions::route('/')];
    }
}
