<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\Testimonial;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Review moderation. Admins cannot create reviews here (no fabricated
 * testimonials); they approve, reject, verify or delete visitor submissions.
 */
class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Ulasan';

    protected static ?string $navigationLabel = 'Moderasi ulasan';

    protected static ?string $modelLabel = 'ulasan';

    protected static ?string $pluralModelLabel = 'ulasan';

    protected static ?string $recordTitleAttribute = 'display_name';

    public static function getNavigationBadge(): ?string
    {
        $pending = Testimonial::query()->where('status', 'pending')->count();

        return $pending ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Isi ulasan (dari pengunjung)')->columns(2)->columnSpanFull()->schema([
                TextInput::make('display_name')->label('Nama tampilan')->required()->maxLength(60),
                TextInput::make('rating')->label('Rating')->numeric()->minValue(1)->maxValue(5)->required(),
                Textarea::make('content')->label('Ulasan')->required()->rows(5)->columnSpanFull()
                    ->helperText('Hapus informasi pribadi/sensitif jika ada, atau tolak ulasan.'),
                TextInput::make('service_category')->label('Layanan')->maxLength(120),
                // Set by the system when a patient submits; shown read-only.
                Select::make('doctor_id')->label('Psikolog yang diulas')->relationship('doctor', 'name')
                    ->disabled()->dehydrated(false)->placeholder('—'),
                Select::make('user_id')->label('Ditulis oleh (akun pasien)')->relationship('patient', 'name')
                    ->disabled()->dehydrated(false)->placeholder('— (ulasan lama / anonim)'),
            ]),
            Section::make('Moderasi')->columns(2)->columnSpanFull()->schema([
                Select::make('status')->label('Status')->required()->native(false)
                    ->options(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']),
                Toggle::make('is_verified')->label('Klien terverifikasi')
                    ->helperText('Aktifkan HANYA jika Anda sudah memastikan penulis benar-benar menggunakan layanan GROWTHEDUH.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['doctor', 'patient']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('display_name')->label('Nama')->searchable()
                    ->description(fn (Testimonial $r) => $r->claims_client ? 'Mengaku pernah menggunakan layanan' : null),
                TextColumn::make('doctor.name')->label('Psikolog')->placeholder('—')->searchable(),
                TextColumn::make('patient.name')->label('Akun pasien')->placeholder('—')
                    ->description(fn (Testimonial $r) => $r->patient?->email)->toggleable(),
                TextColumn::make('rating')->label('Rating')->formatStateUsing(fn (int $state) => str_repeat('★', $state).str_repeat('☆', 5 - $state)),
                TextColumn::make('content')->label('Ulasan')->limit(90)->wrap()->tooltip(fn (Testimonial $r) => $r->content),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$state] ?? $state)
                    ->color(fn (string $state) => ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$state] ?? 'gray'),
                IconColumn::make('is_verified')->label('Terverifikasi')->boolean(),
                TextColumn::make('created_at')->label('Masuk')->date('j M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->default('pending')
                    ->options(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']),
                SelectFilter::make('doctor_id')->label('Psikolog')->relationship('doctor', 'name'),
            ])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (Testimonial $r) => $r->status !== 'approved')
                    ->action(fn (Testimonial $r) => $r->forceFill(['status' => 'approved', 'approved_at' => now()])->save()),
                Action::make('reject')->label('Tolak')->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->visible(fn (Testimonial $r) => $r->status !== 'rejected')
                    ->action(fn (Testimonial $r) => $r->forceFill(['status' => 'rejected', 'approved_at' => null, 'is_verified' => false])->save()),
                Action::make('verify')->label('Tandai terverifikasi')->icon(Heroicon::OutlinedCheckBadge)
                    ->visible(fn (Testimonial $r) => $r->status === 'approved' && ! $r->is_verified)
                    ->requiresConfirmation()
                    ->modalDescription('Tandai sebagai klien terverifikasi HANYA jika Anda telah memastikan penulis ulasan benar-benar menggunakan layanan GROWTHEDUH.')
                    ->action(fn (Testimonial $r) => $r->forceFill(['is_verified' => true])->save()),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTestimonials::route('/'),
            'edit' => EditTestimonial::route('/{record}/edit'),
        ];
    }
}
