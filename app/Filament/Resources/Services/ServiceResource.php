<?php

namespace App\Filament\Resources\Services;

use App\Enums\Role;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Support\Money;
use App\Support\Nav;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static ?string $navigationLabel = 'Layanan';

    protected static ?string $modelLabel = 'layanan';

    protected static ?string $pluralModelLabel = 'layanan';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi utama')->columns(2)->columnSpanFull()->schema([
                TextInput::make('title')->label('Nama layanan')->required()->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, Set $set, ?Service $record) => $record ? null : $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')->label('Slug URL')->required()->maxLength(255)
                    ->alphaDash()->unique(ignoreRecord: true)->helperText('Alamat halaman, mis. konseling-profesional'),
                Textarea::make('summary')->label('Ringkasan (untuk kartu)')->required()->maxLength(400)->rows(2)->columnSpanFull(),
                Textarea::make('description')->label('Deskripsi lengkap')->rows(5)->columnSpanFull(),
                Textarea::make('items')->label('Rincian / sub-layanan')->rows(4)->helperText('Satu item per baris.')->columnSpanFull(),
                Select::make('icon')->label('Ikon')->options(Nav::serviceIcons())->default('leaf'),
                TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
                FileUpload::make('image_path')->label('Ilustrasi (opsional)')->image()
                    ->disk('uploads')->directory('services')->visibility('public')
                    ->maxSize(4096)->preventFilePathTampering()->columnSpanFull(),
            ]),
            Section::make('Informasi praktis (opsional)')
                ->description('Isi hanya jika sudah dikonfirmasi oleh GROWTHEDUH. Kosongkan untuk menyembunyikan.')
                ->columns(3)->columnSpanFull()->schema([
                    TextInput::make('price_info')->label('Biaya')->maxLength(500),
                    TextInput::make('duration_info')->label('Durasi')->maxLength(500),
                    TextInput::make('location_info')->label('Lokasi / format')->maxLength(500),
                ]),
            Section::make('Pemesanan konseling online')
                ->description('Pasien membayar melalui SIMULASI pembayaran (mode development). Harga baru tidak mengubah booking yang sudah dibuat.')
                ->columns(2)->columnSpanFull()->schema([
                    Toggle::make('is_bookable')->label('Dapat dipesan pasien')->live(),
                    TextInput::make('price_per_session')->label('Harga per sesi (Rp)')->numeric()->minValue(1000)->maxValue(999999999)
                        ->default(fn () => (float) (SiteSetting::current()->default_session_price ?? 225000))
                        ->required(fn (Get $get) => (bool) $get('is_bookable')),
                    TextInput::make('session_duration_minutes')->label('Durasi per sesi (menit)')->numeric()->integer()->minValue(15)->maxValue(480)->default(60)->required(),
                    TextInput::make('max_sessions')->label('Maksimal sesi per booking')->numeric()->integer()->minValue(1)->maxValue(20)->default(4)->required(),
                    Select::make('doctors')->label('Psikolog untuk layanan ini')->multiple()->preload()->native(false)
                        ->relationship('doctors', 'name', fn ($query) => $query->where('role', Role::Doctor->value))
                        ->helperText('Kosongkan = semua psikolog yang aktif & terverifikasi.')->columnSpanFull(),
                ]),
            Section::make('WhatsApp')->columnSpanFull()->schema([
                Textarea::make('whatsapp_message')->label('Pesan WhatsApp khusus layanan')->maxLength(500)->rows(2)
                    ->helperText('Kosongkan untuk memakai pesan otomatis yang menyebut nama layanan.'),
                Toggle::make('is_published')->label('Tampilkan di website')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('sort_order')->label('#')->width('3rem'),
                TextColumn::make('title')->label('Layanan')->searchable()->description(fn (Service $r) => '/layanan/'.$r->slug),
                IconColumn::make('is_published')->label('Tampil')->boolean(),
                IconColumn::make('is_bookable')->label('Bisa dipesan')->boolean(),
                TextColumn::make('price_per_session')->label('Harga/sesi')->formatStateUsing(fn ($state) => Money::format($state))->placeholder('—'),
                TextColumn::make('bookings_count')->counts('bookings')->label('Booking'),
                TextColumn::make('updated_at')->label('Diperbarui')->since()->sortable(),
            ])
            ->recordActions([
                Action::make('lihat')->label('Lihat')->icon(Heroicon::OutlinedEye)
                    ->url(fn (Service $r) => route('services.show', $r), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
