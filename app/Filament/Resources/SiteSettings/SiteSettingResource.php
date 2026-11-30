<?php

namespace App\Filament\Resources\SiteSettings;

use App\Filament\Resources\SiteSettings\Pages\EditSiteSetting;
use App\Filament\Resources\SiteSettings\Pages\ListSiteSettings;
use App\Models\SiteSetting;
use App\Support\WhatsApp;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SiteSettingResource extends Resource
{
    protected static ?string $model = SiteSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan situs';

    protected static ?string $modelLabel = 'pengaturan situs';

    protected static ?string $pluralModelLabel = 'pengaturan situs';

    protected static ?string $recordTitleAttribute = 'brand_name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $lines = 'Satu item per baris.';

        return $schema->components([
            Section::make('Identitas brand')->columns(2)->columnSpanFull()->schema([
                TextInput::make('brand_name')->label('Nama brand')->required()->maxLength(80),
                TextInput::make('tagline')->label('Tagline')->maxLength(200),
                FileUpload::make('logo_path')->label('Logo (opsional)')->image()
                    ->disk('uploads')->directory('branding')->visibility('public')->maxSize(4096)->preventFilePathTampering()
                    ->helperText('Kosongkan untuk memakai logo resmi bawaan. Disarankan PNG transparan.')->columnSpanFull(),
            ]),
            Section::make('Konseling, membership & pembayaran')
                ->description('Nilai bawaan untuk layanan/paket BARU. Harga yang sudah ada diubah di Layanan dan Paket membership. Pembayaran masih SIMULASI.')
                ->columns(3)->columnSpanFull()->schema([
                    Select::make('consultation_contact_method')->label('Metode kontak konsultasi')->native(false)->required()
                        ->options(['whatsapp' => 'WhatsApp (nomor admin di bawah)', 'meeting_link' => 'Tautan Zoom / Google Meet + WhatsApp'])
                        ->helperText('WhatsApp tetap menjadi kontak utama.'),
                    TextInput::make('default_session_price')->label('Harga sesi bawaan (Rp)')->numeric()->minValue(0)->required(),
                    TextInput::make('booking_payment_window_minutes')->label('Batas waktu bayar booking (menit)')->numeric()->integer()->minValue(5)->maxValue(1440)->required(),
                    TextInput::make('default_membership_price')->label('Harga membership bawaan (Rp)')->numeric()->minValue(0)->required(),
                    TextInput::make('default_membership_tax_rate')->label('PPN membership bawaan (%)')->numeric()->minValue(0)->maxValue(100)->required(),
                    TextInput::make('default_membership_duration_days')->label('Durasi membership bawaan (hari)')->numeric()->integer()->minValue(1)->maxValue(3650)->required(),
                ]),
            Section::make('Kontak & media sosial')
                ->description('Nomor WhatsApp dipakai oleh semua tombol WhatsApp di website, termasuk koordinasi konseling setelah pembayaran.')
                ->columns(2)->columnSpanFull()->schema([
                    TextInput::make('whatsapp_number')->label('Nomor WhatsApp admin')->maxLength(20)->placeholder('0895xxxxxxxx')
                        ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                            if ($value && ! WhatsApp::normalize($value)) {
                                $fail('Nomor WhatsApp tidak valid (contoh: 089524141255).');
                            }
                        }),
                    TextInput::make('email')->label('Email')->email()->maxLength(255),
                    Textarea::make('whatsapp_message')->label('Pesan WhatsApp bawaan')->maxLength(500)->rows(2)->columnSpanFull(),
                    TextInput::make('instagram_url')->label('URL Instagram')->url()->maxLength(255),
                    TextInput::make('tiktok_url')->label('URL TikTok')->url()->maxLength(255),
                    TextInput::make('linkedin_url')->label('URL LinkedIn')->url()->maxLength(255),
                    TextInput::make('maps_url')->label('Tautan Google Maps (opsional)')->url()->maxLength(255),
                    Textarea::make('address')->label('Alamat / lokasi')->rows(2)->helperText('Kosongkan bila belum ada lokasi resmi.'),
                    Textarea::make('business_hours')->label('Jam layanan')->rows(2)->placeholder('Senin–Jumat, 09.00–17.00 WIB'),
                ]),
            Section::make('Beranda')->columnSpanFull()->schema([
                TextInput::make('hero_headline')->label('Judul utama (hero)')->maxLength(200),
                Textarea::make('hero_description')->label('Deskripsi hero')->maxLength(600)->rows(3),
            ]),
            Section::make('Tentang kami')->columns(2)->columnSpanFull()->schema([
                Textarea::make('about_intro')->label('Pengantar')->rows(3)->columnSpanFull(),
                Textarea::make('brand_story')->label('Cerita brand')->rows(5)->columnSpanFull(),
                Textarea::make('vision')->label('Visi')->rows(2)->columnSpanFull(),
                Textarea::make('mission')->label('Misi')->rows(6)->helperText($lines),
                Textarea::make('values_text')->label('Nilai-nilai')->rows(6)->helperText($lines),
            ]),
            Section::make('Footer & informasi darurat')->columns(2)->columnSpanFull()->schema([
                Textarea::make('footer_description')->label('Deskripsi footer')->maxLength(400)->rows(3),
                Textarea::make('emergency_info')->label('Informasi darurat')->rows(4),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSiteSettings::route('/'),
            'edit' => EditSiteSetting::route('/{record}/edit'),
        ];
    }
}
