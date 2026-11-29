<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\DoctorProfile;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * User management: patients, psychologists and admins.
 * Admins create psychologist accounts here and approve / deactivate them.
 * An admin can never demote, deactivate or delete their own account.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengguna';

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        $pending = DoctorProfile::query()->where('verification_status', VerificationStatus::Pending)
            ->whereHas('user', fn (Builder $q) => $q->where('role', Role::Doctor))->count();

        return $pending ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Psikolog menunggu verifikasi';
    }

    public static function isSelf(?User $record): bool
    {
        return $record !== null && $record->is(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        $isDoctor = fn (Get $get) => self::roleValue($get('role')) === Role::Doctor->value;
        $isPatient = fn (Get $get) => self::roleValue($get('role')) === Role::Patient->value;

        return $schema->components([
            Section::make('Akun')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama lengkap')->required()->maxLength(120),
                TextInput::make('email')->label('Email')->email()->required()->maxLength(190)->unique(ignoreRecord: true),
                Select::make('role')->label('Peran')->options(Role::options())->required()->native(false)
                    ->default(Role::Patient->value)->live()
                    ->disabled(fn (?User $record) => self::isSelf($record))
                    ->helperText(fn (?User $record) => self::isSelf($record)
                        ? 'Anda tidak dapat mengubah peran akun Anda sendiri.'
                        : 'Admin dapat membuka /admin. Psikolog & pasien hanya dashboard masing-masing.'),
                Toggle::make('is_active')->label('Akun aktif')->default(true)->inline(false)
                    ->disabled(fn (?User $record) => self::isSelf($record))
                    ->helperText('Akun nonaktif tidak dapat masuk.'),
                TextInput::make('password')->label(fn (string $operation) => $operation === 'create' ? 'Kata sandi' : 'Kata sandi baru')
                    ->password()->revealable()->minLength(8)->maxLength(190)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter. Sampaikan ke pengguna secara aman.'),
            ]),

            Section::make('Profil pasien')->columns(2)->columnSpanFull()
                ->relationship('patientProfile', condition: $isPatient)
                ->visible($isPatient)
                ->schema([
                    TextInput::make('phone')->label('Nomor HP')->tel()->required()->maxLength(20),
                    TextInput::make('city')->label('Kota')->maxLength(100),
                    DatePicker::make('birth_date')->label('Tanggal lahir')->native(false)->maxDate(now()->subDay()),
                ]),

            Section::make('Profil psikolog')->columns(2)->columnSpanFull()
                ->relationship('doctorProfile', condition: $isDoctor)
                ->visible($isDoctor)
                ->schema([
                    TextInput::make('specialization')->label('Spesialisasi')->maxLength(160)->placeholder('contoh: Psikologi Klinis'),
                    TextInput::make('license_number')->label('Nomor STR / SIP')->maxLength(100)
                        ->helperText('Isi hanya nomor yang sudah Anda verifikasi.'),
                    TextInput::make('phone')->label('Nomor HP')->tel()->maxLength(20),
                    Select::make('team_member_id')->label('Profil publik (Tim)')->relationship('teamMember', 'full_name')
                        ->searchable()->preload()->native(false)
                        ->helperText('Opsional: hubungkan ke profil di halaman Tim Profesional.'),
                    FileUpload::make('photo_path')->label('Foto profil')->image()->imageEditor()
                        ->disk('uploads')->directory('doctors')->visibility('public')->maxSize(2048)
                        ->preventFilePathTampering()->columnSpanFull(),
                ]),

            Section::make('Verifikasi psikolog')->columnSpanFull()->visible($isDoctor)->schema([
                Select::make('doctor_verification')->label('Status verifikasi')->options(VerificationStatus::options())
                    ->native(false)->required($isDoctor)->dehydrated(false)
                    ->default(VerificationStatus::Pending->value)
                    ->afterStateHydrated(function (Select $component, ?User $record) {
                        if ($status = $record?->doctorProfile?->verification_status) {
                            $component->state($status->value);
                        }
                    })
                    ->helperText('Psikolog hanya dapat masuk jika statusnya "Terverifikasi" dan akunnya aktif.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('doctorProfile', 'patientProfile'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->description(fn (User $r) => $r->email),
                TextColumn::make('email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('role')->label('Peran')->badge()
                    ->getStateUsing(fn (User $r) => $r->role?->label() ?? 'Tidak valid')
                    ->color(fn (User $r) => match ($r->role) {
                        Role::Admin => 'primary',
                        Role::Doctor => 'info',
                        Role::Patient => 'gray',
                        default => 'danger',
                    }),
                TextColumn::make('doctorProfile.verification_status')->label('Verifikasi')->badge()
                    ->formatStateUsing(fn (?VerificationStatus $state) => $state?->label())
                    ->color(fn (?VerificationStatus $state) => $state?->color() ?? 'gray')
                    ->placeholder('—')
                    ->getStateUsing(fn (User $r) => $r->isDoctor() ? $r->doctorProfile?->verification_status : null),
                TextColumn::make('phone')->label('Nomor HP')->placeholder('—')
                    ->getStateUsing(fn (User $r) => $r->patientProfile?->phone ?? $r->doctorProfile?->phone),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('created_at')->label('Terdaftar')->date('j M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Peran')->options(Role::options()),
                TernaryFilter::make('is_active')->label('Status akun')->trueLabel('Aktif')->falseLabel('Nonaktif'),
                SelectFilter::make('verification')->label('Verifikasi psikolog')->options(VerificationStatus::options())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null,
                        fn (Builder $q, string $status) => $q->where('role', Role::Doctor)
                            ->whereHas('doctorProfile', fn (Builder $p) => $p->where('verification_status', $status)))),
            ])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (User $r) => $r->isDoctor() && ! $r->doctorProfile?->isApproved())
                    ->requiresConfirmation()
                    ->modalDescription('Setujui psikolog ini HANYA jika data profesional (termasuk STR/SIP) sudah Anda verifikasi.')
                    ->action(fn (User $r) => $r->doctorProfile()->firstOrCreate()->approve()),
                Action::make('reject')->label('Tolak')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (User $r) => $r->isDoctor() && $r->doctorProfile?->verification_status !== VerificationStatus::Rejected)
                    ->requiresConfirmation()
                    ->action(fn (User $r) => $r->doctorProfile()->firstOrCreate()->reject()),
                Action::make('deactivate')->label('Nonaktifkan')->icon(Heroicon::OutlinedNoSymbol)->color('warning')
                    ->visible(fn (User $r) => $r->is_active && ! self::isSelf($r))
                    ->requiresConfirmation()->modalDescription('Pengguna ini tidak akan bisa masuk sampai diaktifkan kembali.')
                    ->action(fn (User $r) => $r->forceFill(['is_active' => false])->save()),
                Action::make('activate')->label('Aktifkan')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (User $r) => ! $r->is_active)
                    ->action(fn (User $r) => $r->forceFill(['is_active' => true])->save()),
                EditAction::make(),
                DeleteAction::make()->hidden(fn (User $r) => self::isSelf($r)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    /** Select state may be an enum (hydrated from the model) or a string. */
    public static function roleValue(mixed $role): ?string
    {
        return $role instanceof Role ? $role->value : $role;
    }
}
