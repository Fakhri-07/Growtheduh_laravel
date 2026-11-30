<?php

namespace App\Filament\Resources\Membership;

use App\Enums\Membership\RequestStatus;
use App\Filament\Resources\Membership\MembershipRequestResource\Pages;
use App\Models\MembershipRequest;
use App\Services\MembershipException;
use App\Services\MembershipService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Patients' Premium requests. Approving = an administrator grants Premium
 * (NOT a payment confirmation). Records are never edited or deleted here.
 */
class MembershipRequestResource extends Resource
{
    protected static ?string $model = MembershipRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Membership';

    protected static ?string $navigationLabel = 'Pengajuan Premium';

    protected static ?string $modelLabel = 'pengajuan';

    protected static ?string $pluralModelLabel = 'pengajuan Premium';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $pending = MembershipRequest::query()->where('status', RequestStatus::Pending->value)->count();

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

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['patient', 'reviewer', 'plan']))
            ->defaultSort('requested_at', 'desc')
            ->columns([
                TextColumn::make('patient.name')->label('Pasien')->description(fn (MembershipRequest $r) => $r->patient?->email)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('patient', fn (Builder $p) => $p
                        ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))),
                TextColumn::make('plan_snapshot.name')->label('Paket')
                    ->description(fn (MembershipRequest $r) => isset($r->plan_snapshot['duration_days']) ? $r->plan_snapshot['duration_days'].' hari' : null),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (RequestStatus $state) => $state->label())->color(fn (RequestStatus $state) => $state->color()),
                TextColumn::make('requested_at')->label('Diajukan')->dateTime('j M Y H:i')->sortable(),
                TextColumn::make('reviewer.name')->label('Ditinjau oleh')->placeholder('—')
                    ->description(fn (MembershipRequest $r) => $r->rejection_reason ? 'Alasan: '.$r->rejection_reason : null),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(RequestStatus::options())->default(RequestStatus::Pending->value),
                SelectFilter::make('membership_plan_id')->label('Paket')->relationship('plan', 'name'),
            ])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (MembershipRequest $r) => $r->status === RequestStatus::Pending)
                    ->requiresConfirmation()
                    ->modalHeading('Setujui pengajuan Premium?')
                    ->modalDescription('Ini memberikan membership Premium sesuai durasi paket (diperpanjang setelah periode aktif bila ada). Persetujuan ini BUKAN konfirmasi pembayaran.')
                    ->action(function (MembershipRequest $record) {
                        try {
                            $sub = app(MembershipService::class)->approve($record, auth()->user());
                            Notification::make()->success()->title('Premium diberikan hingga '.$sub->ends_at->translatedFormat('j F Y'))->send();
                        } catch (MembershipException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                Action::make('reject')->label('Tolak')->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->visible(fn (MembershipRequest $r) => $r->status === RequestStatus::Pending)
                    ->schema([
                        Textarea::make('reason')->label('Alasan penolakan (dilihat pasien)')->required()->maxLength(500)->rows(3),
                    ])
                    ->action(function (MembershipRequest $record, array $data) {
                        try {
                            app(MembershipService::class)->reject($record, auth()->user(), (string) $data['reason']);
                            Notification::make()->success()->title('Pengajuan ditolak')->send();
                        } catch (MembershipException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMembershipRequests::route('/')];
    }
}
