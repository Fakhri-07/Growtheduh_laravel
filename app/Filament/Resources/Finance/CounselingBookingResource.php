<?php

namespace App\Filament\Resources\Finance;

use App\Enums\Counseling\BookingStatus;
use App\Enums\Role;
use App\Filament\Resources\Finance\CounselingBookingResource\Pages\ListCounselingBookings;
use App\Models\CounselingBooking;
use App\Services\CounselingService;
use App\Services\MembershipException;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** All counseling bookings. Paid = simulated payment in this phase. */
class CounselingBookingResource extends Resource
{
    protected static ?string $model = CounselingBooking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Konseling & Keuangan';

    protected static ?string $navigationLabel = 'Booking konseling';

    protected static ?string $modelLabel = 'booking';

    protected static ?string $pluralModelLabel = 'booking konseling';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['patient', 'doctor', 'transaction']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Kode')->searchable()->copyable(),
                TextColumn::make('patient.name')->label('Pasien')->description(fn (CounselingBooking $r) => $r->patient?->email)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('patient', fn (Builder $p) => $p
                        ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))),
                TextColumn::make('doctor.name')->label('Psikolog')->description(fn (CounselingBooking $r) => $r->serviceName())
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('doctor', fn (Builder $d) => $d->where('name', 'like', "%{$search}%"))),
                TextColumn::make('scheduled_at')->label('Jadwal')->dateTime('j M Y H:i')->sortable()
                    ->description(fn (CounselingBooking $r) => $r->sessions.' sesi × '.$r->duration_minutes.' mnt'),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => Money::format($state))
                    ->description(fn (CounselingBooking $r) => $r->transaction ? $r->transaction->reference.' · '.$r->transaction->status->label() : null),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
                TextColumn::make('meeting_url')->label('Tautan')->limit(28)->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(BookingStatus::options()),
                SelectFilter::make('doctor_id')->label('Psikolog')->relationship('doctor', 'name', fn (Builder $query) => $query->where('role', Role::Doctor->value)),
                SelectFilter::make('service_id')->label('Layanan')->relationship('service', 'title'),
                Filter::make('jadwal')->schema([
                    DatePicker::make('from')->label('Jadwal dari'),
                    DatePicker::make('until')->label('Jadwal sampai'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('scheduled_at', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('scheduled_at', '<=', $d))),
            ])
            ->recordActions([
                Action::make('meeting')->label('Tautan')->icon(Heroicon::OutlinedVideoCamera)->color('gray')
                    ->visible(fn (CounselingBooking $r) => $r->canAccessConsultation())
                    ->fillForm(fn (CounselingBooking $r) => ['meeting_platform' => $r->meeting_platform ?? 'zoom', 'meeting_url' => $r->meeting_url, 'meeting_instructions' => $r->meeting_instructions])
                    ->schema([
                        Select::make('meeting_platform')->label('Platform')->options(['zoom' => 'Zoom', 'google_meet' => 'Google Meet', 'other' => 'Lainnya'])->native(false),
                        TextInput::make('meeting_url')->label('Tautan (https://…)')->url()->maxLength(500)
                            ->helperText('Dibuat manual di Zoom/Google Meet — tidak ada integrasi otomatis.'),
                        Textarea::make('meeting_instructions')->label('Instruksi untuk pasien')->maxLength(1000),
                    ])
                    ->action(function (CounselingBooking $record, array $data, Action $action) {
                        try {
                            app(CounselingService::class)->setMeeting($record, auth()->user(), $data['meeting_platform'] ?? null, $data['meeting_url'] ?? null, $data['meeting_instructions'] ?? null);
                            Notification::make()->success()->title('Tautan disimpan')->send();
                        } catch (MembershipException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                            $action->halt();
                        }
                    }),
                Action::make('complete')->label('Selesai')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (CounselingBooking $r) => $r->status === BookingStatus::Confirmed)->requiresConfirmation()
                    ->action(fn (CounselingBooking $record) => app(CounselingService::class)->complete($record, auth()->user())),
                Action::make('cancel')->label('Batalkan')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (CounselingBooking $r) => in_array($r->status, [BookingStatus::PendingPayment, BookingStatus::Confirmed], true))
                    ->modalDescription('Booking yang sudah dibayar akan ditandai "dikembalikan (simulasi)" dan bagi hasilnya dibalik. Tidak ada uang yang ditransfer.')
                    ->schema([Textarea::make('reason')->label('Alasan pembatalan')->required()->maxLength(500)])
                    ->action(function (CounselingBooking $record, array $data, Action $action) {
                        try {
                            app(CounselingService::class)->cancel($record, auth()->user(), (string) $data['reason']);
                            Notification::make()->success()->title('Booking dibatalkan')->send();
                        } catch (MembershipException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                            $action->halt();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCounselingBookings::route('/')];
    }
}
