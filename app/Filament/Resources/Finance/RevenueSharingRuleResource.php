<?php

namespace App\Filament\Resources\Finance;

use App\Enums\Role;
use App\Filament\Resources\Finance\RevenueSharingRuleResource\Pages;
use App\Models\RevenueSharingRule;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Revenue-sharing rules for counseling. Doctor % + platform % must equal 100.
 * Precedence: psychologist + service → psychologist → service → global.
 * Rules are deactivated rather than deleted so history stays explainable.
 */
class RevenueSharingRuleResource extends Resource
{
    protected static ?string $model = RevenueSharingRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Konseling & Keuangan';

    protected static ?string $navigationLabel = 'Aturan bagi hasil';

    protected static ?string $modelLabel = 'aturan bagi hasil';

    protected static ?string $pluralModelLabel = 'aturan bagi hasil';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Text::make('Urutan prioritas: psikolog + layanan → psikolog → layanan → global. Perubahan hanya berlaku untuk transaksi berikutnya; catatan lama tidak berubah.')->columnSpanFull(),
            Section::make('Aturan')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama aturan')->required()->maxLength(120),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                Select::make('doctor_id')->label('Psikolog')->placeholder('Semua psikolog')->native(false)->searchable()->preload()
                    ->relationship('doctor', 'name', fn (Builder $query) => $query->where('role', Role::Doctor->value)),
                Select::make('service_id')->label('Layanan')->placeholder('Semua layanan')->native(false)->relationship('service', 'title'),
                TextInput::make('doctor_percentage')->label('Bagian psikolog (%)')->numeric()->required()->minValue(0)->maxValue(100)
                    ->live(onBlur: true)->afterStateUpdated(fn ($state, Set $set) => is_numeric($state) ? $set('platform_percentage', round(100 - (float) $state, 2)) : null),
                TextInput::make('platform_percentage')->label('Bagian GROWTHEDUH (%)')->numeric()->required()->minValue(0)->maxValue(100)
                    ->rule(fn ($get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                        if (round((float) $value + (float) $get('doctor_percentage'), 2) !== 100.0) {
                            $fail('Bagian psikolog + GROWTHEDUH harus tepat 100%.');
                        }
                    }),
                TextInput::make('notes')->label('Catatan')->maxLength(500)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['doctor', 'service']))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Aturan')->searchable()->description(fn (RevenueSharingRule $r) => $r->scopeLabel()),
                TextColumn::make('doctor.name')->label('Psikolog')->placeholder('Semua'),
                TextColumn::make('service.title')->label('Layanan')->placeholder('Semua'),
                TextColumn::make('doctor_percentage')->label('Psikolog')->suffix('%'),
                TextColumn::make('platform_percentage')->label('GROWTHEDUH')->suffix('%'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRevenueSharingRules::route('/'),
            'create' => Pages\CreateRevenueSharingRule::route('/create'),
            'edit' => Pages\EditRevenueSharingRule::route('/{record}/edit'),
        ];
    }
}
