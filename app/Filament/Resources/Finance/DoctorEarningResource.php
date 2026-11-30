<?php

namespace App\Filament\Resources\Finance;

use App\Enums\Role;
use App\Filament\Resources\Finance\DoctorEarningResource\Pages\ListDoctorEarnings;
use App\Models\DoctorEarning;
use App\Support\Money;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Psychologist earnings / platform revenue from counseling — accounting
 * snapshots of SIMULATED payments. No payouts or bank transfers exist.
 * Membership revenue is not part of this report.
 */
class DoctorEarningResource extends Resource
{
    protected static ?string $model = DoctorEarning::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Konseling & Keuangan';

    protected static ?string $navigationLabel = 'Pendapatan psikolog';

    protected static ?string $modelLabel = 'pendapatan';

    protected static ?string $pluralModelLabel = 'pendapatan konseling (simulasi)';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $money = fn ($state) => Money::format($state);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['doctor', 'transaction', 'booking']))
            ->defaultSort('calculated_at', 'desc')
            ->description('Catatan akuntansi dari transaksi SIMULASI — bukan uang yang benar-benar diterima. Belum ada pencairan.')
            ->columns([
                TextColumn::make('calculated_at')->label('Dihitung')->dateTime('j M Y H:i')->sortable(),
                TextColumn::make('doctor.name')->label('Psikolog')->placeholder('—')
                    ->description(fn (DoctorEarning $r) => $r->booking?->reference),
                TextColumn::make('transaction.reference')->label('Transaksi'),
                TextColumn::make('rule_snapshot.name')->label('Aturan')
                    ->description(fn (DoctorEarning $r) => (float) $r->doctor_percentage.'% / '.(float) $r->platform_percentage.'%'),
                TextColumn::make('gross_amount')->label('Bruto')->formatStateUsing($money)->summarize(Sum::make()->label('Total')->formatStateUsing($money)),
                TextColumn::make('doctor_share')->label('Bagian psikolog')->formatStateUsing($money)->summarize(Sum::make()->label('Total')->formatStateUsing($money)),
                TextColumn::make('platform_share')->label('Bagian GROWTHEDUH')->formatStateUsing($money)->summarize(Sum::make()->label('Total')->formatStateUsing($money)),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'reversed' ? 'Dibalik (refund)' : 'Tercatat (simulasi)')
                    ->color(fn (string $state) => $state === 'reversed' ? 'gray' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('doctor_id')->label('Psikolog')->relationship('doctor', 'name', fn (Builder $query) => $query->where('role', Role::Doctor->value)),
                SelectFilter::make('status')->label('Status')->options(['recorded' => 'Tercatat', 'reversed' => 'Dibalik'])->default('recorded'),
                Filter::make('periode')->schema([
                    DatePicker::make('from')->label('Dari'),
                    DatePicker::make('until')->label('Sampai'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('calculated_at', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('calculated_at', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDoctorEarnings::route('/')];
    }
}
