<?php

namespace App\Filament\Resources\Membership;

use App\Enums\Membership\ActivationType;
use App\Enums\Membership\SubscriptionStatus;
use App\Filament\Resources\Membership\SubscriptionResource\Pages;
use App\Models\Subscription;
use App\Services\MembershipException;
use App\Services\MembershipService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use UnitEnum;

/**
 * Premium periods (history is never edited). New periods are created by
 * approving a request or with "Berikan Premium" on the list page.
 */
class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Membership';

    protected static ?string $navigationLabel = 'Member Premium';

    protected static ?string $modelLabel = 'membership Premium';

    protected static ?string $pluralModelLabel = 'membership Premium';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false; // use the "Berikan Premium" action (audited) instead
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['patient', 'activatedBy']))
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('patient.name')->label('Pasien')->description(fn (Subscription $r) => $r->patient?->email)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('patient', fn (Builder $p) => $p
                        ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))),
                TextColumn::make('plan_snapshot.name')->label('Paket'),
                TextColumn::make('status')->label('Status')->badge()
                    ->getStateUsing(fn (Subscription $r) => $r->effectiveStatus()->label())
                    ->color(fn (Subscription $r) => $r->effectiveStatus()->color()),
                TextColumn::make('starts_at')->label('Mulai')->date('j M Y')->sortable(),
                TextColumn::make('ends_at')->label('Berakhir')->date('j M Y')->sortable(),
                TextColumn::make('activation_type')->label('Jenis aktivasi')
                    ->formatStateUsing(fn (ActivationType $state) => $state->label())
                    ->description(fn (Subscription $r) => $r->activatedBy ? 'oleh '.$r->activatedBy->name : null),
                TextColumn::make('activation_reason')->label('Alasan')->limit(50)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('current')->label('Sedang aktif')
                    ->query(fn (Builder $query) => $query->current()),
                SelectFilter::make('status')->label('Status tersimpan')->options(SubscriptionStatus::options()),
                SelectFilter::make('membership_plan_id')->label('Paket')->relationship('plan', 'name'),
                SelectFilter::make('activation_type')->label('Jenis aktivasi')->options(ActivationType::options()),
            ])
            ->recordActions([
                Action::make('adjust')->label('Ubah berakhir')->icon(Heroicon::OutlinedCalendarDays)->color('gray')
                    ->visible(fn (Subscription $r) => $r->status === SubscriptionStatus::Active && $r->ends_at->isFuture())
                    ->fillForm(fn (Subscription $r) => ['ends_at' => $r->ends_at])
                    ->schema([
                        DateTimePicker::make('ends_at')->label('Tanggal berakhir baru')->seconds(false)->required(),
                        Textarea::make('reason')->label('Alasan (tercatat di log)')->required()->maxLength(500),
                    ])
                    ->action(function (Subscription $record, array $data, Action $action) {
                        try {
                            app(MembershipService::class)->adjustEndDate($record, auth()->user(), Carbon::parse($data['ends_at']), (string) $data['reason']);
                            Notification::make()->success()->title('Tanggal berakhir diperbarui')->send();
                        } catch (MembershipException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                            $action->halt();
                        }
                    }),
                Action::make('cancel')->label('Cabut Premium')->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                    ->visible(fn (Subscription $r) => $r->status === SubscriptionStatus::Active && $r->ends_at->isFuture())
                    ->schema([Textarea::make('reason')->label('Alasan pencabutan')->required()->maxLength(500)])
                    ->action(function (Subscription $record, array $data) {
                        try {
                            app(MembershipService::class)->cancelSubscription($record, auth()->user(), (string) $data['reason']);
                            Notification::make()->success()->title('Membership dibatalkan')->send();
                        } catch (MembershipException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSubscriptions::route('/')];
    }
}
