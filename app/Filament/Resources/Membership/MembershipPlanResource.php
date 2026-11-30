<?php

namespace App\Filament\Resources\Membership;

use App\Filament\Resources\Membership\MembershipPlanResource\Pages;
use App\Models\MembershipPlan;
use App\Models\SiteSetting;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/** Premium membership plans (separate from counseling services). Prices are display info only. */
class MembershipPlanResource extends Resource
{
    protected static ?string $model = MembershipPlan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Membership';

    protected static ?string $navigationLabel = 'Paket membership';

    protected static ?string $modelLabel = 'paket membership';

    protected static ?string $pluralModelLabel = 'paket membership';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Paket')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama paket')->required()->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, Set $set, ?MembershipPlan $record) => $record ? null : $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')->label('Slug')->required()->alphaDash()->maxLength(120)->unique(ignoreRecord: true),
                TextInput::make('price')->label('Harga (Rp)')->numeric()->minValue(0)->maxValue(999999999)->live(onBlur: true)
                    ->default(fn () => (float) (SiteSetting::current()->default_membership_price ?? 367000))
                    ->helperText('Dibayar melalui SIMULASI pembayaran. Kosongkan agar paket tidak dapat dibeli ("Hubungi admin").'),
                TextInput::make('duration_days')->label('Durasi (hari)')->numeric()->integer()->required()->minValue(1)->maxValue(3650)
                    ->default(fn () => (int) (SiteSetting::current()->default_membership_duration_days ?? 30))
                    ->helperText('Contoh: 30, 90, 180, 365.'),
                Toggle::make('price_includes_tax')->label('Harga sudah termasuk PPN')->default(true)->live(),
                TextInput::make('tax_rate')->label('Tarif PPN (%)')->numeric()->minValue(0)->maxValue(100)->required()->live(onBlur: true)
                    ->default(fn () => (float) (SiteSetting::current()->default_membership_tax_rate ?? 11))
                    ->helperText(function (Get $get) {
                        if (! is_numeric($get('price'))) {
                            return null;
                        }
                        $b = MembershipPlan::taxBreakdown((float) $get('price'), (float) $get('tax_rate'), (bool) $get('price_includes_tax'));

                        return 'DPP '.Money::format($b['base']).' + PPN '.Money::format($b['tax']).' = total '.Money::format($b['total']);
                    }),
                Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                TextInput::make('promo_text')->label('Teks promo (opsional)')->maxLength(200),
                TextInput::make('sort_order')->label('Urutan')->numeric()->integer()->default(0),
                Toggle::make('is_active')->label('Aktif (dapat diajukan pasien)')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label('Paket')->searchable()->description(fn (MembershipPlan $r) => $r->promo_text),
                TextColumn::make('price')->label('Harga')->formatStateUsing(fn ($state) => MembershipPlan::formatPrice($state))->placeholder('Hubungi admin')
                    ->description(fn (MembershipPlan $r) => $r->price === null ? null : ($r->price_includes_tax ? 'termasuk' : 'belum termasuk').' PPN '.(float) $r->tax_rate.'%'),
                TextColumn::make('duration_days')->label('Durasi')->suffix(' hari'),
                TextColumn::make('benefits_count')->counts('benefits')->label('Manfaat khusus'),
                TextColumn::make('subscriptions_count')->counts('subscriptions')->label('Langganan'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                // Plans with history are deactivated instead of deleted.
                DeleteAction::make()->hidden(fn (MembershipPlan $r) => $r->subscriptions()->exists() || $r->requests()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMembershipPlans::route('/'),
            'create' => Pages\CreateMembershipPlan::route('/create'),
            'edit' => Pages\EditMembershipPlan::route('/{record}/edit'),
        ];
    }
}
