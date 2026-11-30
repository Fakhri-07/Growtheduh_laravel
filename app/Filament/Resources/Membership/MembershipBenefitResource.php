<?php

namespace App\Filament\Resources\Membership;

use App\Enums\Membership\BenefitType;
use App\Filament\Resources\Membership\MembershipBenefitResource\Pages;
use App\Models\MembershipBenefit;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Configurable Premium benefits, incl. discounts on counseling services (calculated server-side). */
class MembershipBenefitResource extends Resource
{
    protected static ?string $model = MembershipBenefit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Membership';

    protected static ?string $navigationLabel = 'Manfaat Premium';

    protected static ?string $modelLabel = 'manfaat';

    protected static ?string $pluralModelLabel = 'manfaat Premium';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        $isDiscount = fn (Get $get) => self::typeValue($get('benefit_type')) === BenefitType::ServiceDiscount->value;

        return $schema->components([
            Section::make('Manfaat')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama manfaat')->required()->maxLength(160),
                Select::make('benefit_type')->label('Jenis')->options(BenefitType::options())->required()->native(false)->live(),
                Select::make('membership_plan_id')->label('Berlaku untuk paket')->relationship('plan', 'name')
                    ->placeholder('Semua paket Premium')->native(false),
                TextInput::make('sort_order')->label('Urutan')->numeric()->integer()->default(0),
                Textarea::make('description')->label('Deskripsi')->rows(2)->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]),
            Section::make('Diskon layanan')->columns(2)->columnSpanFull()->visible($isDiscount)
                ->description('Dihitung di server berdasarkan layanan. Belum diterapkan ke pembayaran (belum ada pembayaran online).')
                ->schema([
                    Select::make('discount_type')->label('Tipe diskon')->native(false)->required($isDiscount)
                        ->options([MembershipBenefit::DISCOUNT_PERCENTAGE => 'Persentase (%)', MembershipBenefit::DISCOUNT_FIXED => 'Potongan tetap (Rp)']),
                    TextInput::make('benefit_value')->label('Nilai diskon')->numeric()->minValue(0)->maxValue(999999999)->required($isDiscount)
                        ->rule(fn (Get $get) => $get('discount_type') === MembershipBenefit::DISCOUNT_PERCENTAGE ? 'max:100' : null),
                    TextInput::make('max_discount')->label('Maksimal potongan (Rp, opsional)')->numeric()->minValue(0),
                    TextInput::make('min_purchase')->label('Minimal transaksi (Rp, opsional)')->numeric()->minValue(0),
                    Select::make('configuration.service_ids')->label('Layanan yang berlaku')->multiple()->native(false)
                        ->options(fn () => Service::query()->orderBy('sort_order')->pluck('title', 'id'))
                        ->helperText('Kosongkan = semua layanan.'),
                ]),
            Section::make('Periode berlaku (opsional)')->columns(2)->columnSpanFull()->schema([
                DateTimePicker::make('starts_at')->label('Mulai')->seconds(false),
                DateTimePicker::make('ends_at')->label('Berakhir')->seconds(false)->after('starts_at'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label('Manfaat')->searchable()->description(fn (MembershipBenefit $r) => $r->summary()),
                TextColumn::make('benefit_type')->label('Jenis')->badge()->formatStateUsing(fn (BenefitType $state) => $state->label()),
                TextColumn::make('plan.name')->label('Paket')->placeholder('Semua paket Premium'),
                TextColumn::make('ends_at')->label('Berakhir')->date('j M Y')->placeholder('—'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('benefit_type')->label('Jenis')->options(BenefitType::options()),
                SelectFilter::make('membership_plan_id')->label('Paket')->relationship('plan', 'name'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMembershipBenefits::route('/'),
            'create' => Pages\CreateMembershipBenefit::route('/create'),
            'edit' => Pages\EditMembershipBenefit::route('/{record}/edit'),
        ];
    }

    private static function typeValue(mixed $type): ?string
    {
        return $type instanceof BenefitType ? $type->value : $type;
    }
}
