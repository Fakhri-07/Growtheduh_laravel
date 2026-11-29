<?php

namespace App\Filament\Resources\TeamMembers;

use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Models\TeamMember;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static ?string $navigationLabel = 'Profil & Tim';

    protected static ?string $modelLabel = 'profil';

    protected static ?string $pluralModelLabel = 'profil & tim';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function form(Schema $schema): Schema
    {
        $lines = 'Satu item per baris.';

        return $schema->components([
            Text::make('Isi hanya informasi yang sudah dikonfirmasi. Jangan mencantumkan nomor registrasi, lisensi, atau sertifikasi yang belum diverifikasi.')
                ->columnSpanFull(),
            Section::make('Identitas')->columns(2)->columnSpanFull()->schema([
                TextInput::make('full_name')->label('Nama lengkap & gelar')->required()->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, Set $set, ?TeamMember $record) => $record ? null : $set('slug', Str::slug(Str::before((string) $state, ',')))),
                TextInput::make('professional_title')->label('Jabatan / peran profesional')->maxLength(160),
                TextInput::make('slug')->label('Slug URL')->required()->alphaDash()->unique(ignoreRecord: true),
                TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
                FileUpload::make('portrait_path')->label('Foto profil')->image()->imageEditor()
                    ->disk('uploads')->directory('team')->visibility('public')
                    ->maxSize(4096)->preventFilePathTampering(allowFilePathUsing: fn (string $file) => str_starts_with($file, 'images/'))
                    ->columnSpanFull(),
            ]),
            Section::make('Profil')->columns(2)->columnSpanFull()->schema([
                Textarea::make('short_bio')->label('Bio singkat')->maxLength(400)->rows(2)->columnSpanFull(),
                Textarea::make('biography')->label('Tentang profesional (biografi)')->rows(6)->columnSpanFull(),
                Textarea::make('education')->label('Pendidikan')->rows(3)->helperText($lines),
                Textarea::make('specializations')->label('Bidang keahlian')->rows(3)->helperText($lines),
                Textarea::make('experience')->label('Pengalaman profesional')->rows(3)->helperText($lines),
                Textarea::make('qualifications')->label('Sertifikasi dan legalitas')->rows(3)->helperText($lines.' Hanya yang sudah terverifikasi.'),
            ]),
            Section::make('Tautan & tampilan')->columns(2)->columnSpanFull()->schema([
                TextInput::make('linkedin_url')->label('URL LinkedIn')->url()->maxLength(255),
                TextInput::make('profile_url')->label('Profil profesional lain')->url()->maxLength(255),
                Toggle::make('is_published')->label('Tampilkan di website')->default(true),
                Toggle::make('is_featured')->label('Profil utama (tampil di beranda)')
                    ->helperText('Hanya satu profil utama; yang lain otomatis dinonaktifkan.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('portrait_path')->label('Foto')->disk('uploads')->circular()
                    ->getStateUsing(fn (TeamMember $r) => $r->portraitUrl()),
                TextColumn::make('full_name')->label('Nama')->searchable()->description(fn (TeamMember $r) => $r->professional_title),
                IconColumn::make('is_featured')->label('Utama')->boolean(),
                IconColumn::make('is_published')->label('Tampil')->boolean(),
            ])
            ->recordActions([
                Action::make('lihat')->label('Lihat')->icon(Heroicon::OutlinedEye)
                    ->url(fn (TeamMember $r) => route('team.show', $r), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }
}
