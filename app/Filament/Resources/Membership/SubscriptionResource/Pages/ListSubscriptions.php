<?php

namespace App\Filament\Resources\Membership\SubscriptionResource\Pages;

use App\Enums\Membership\ActivationType;
use App\Enums\Role;
use App\Filament\Resources\Membership\SubscriptionResource;
use App\Models\MembershipPlan;
use App\Models\User;
use App\Services\MembershipException;
use App\Services\MembershipService;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

class ListSubscriptions extends ListRecords
{
    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('grant')->label('Berikan Premium')->icon(Heroicon::OutlinedGift)->color('primary')
                ->modalHeading('Berikan membership Premium')
                ->modalDescription('Pemberian langsung oleh admin (promosi, komplimen, pengujian). Tercatat di log aktivitas. Bukan pembayaran.')
                ->schema([
                    Select::make('user_id')->label('Pasien')->required()->searchable()
                        ->getSearchResultsUsing(fn (string $search) => User::query()->where('role', Role::Patient->value)->where('is_active', true)
                            ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                            ->limit(20)->get()->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->email})"]))
                        ->getOptionLabelUsing(fn ($value) => ($u = User::find($value)) ? "{$u->name} ({$u->email})" : null),
                    Select::make('membership_plan_id')->label('Paket')->required()->native(false)
                        ->options(fn () => MembershipPlan::query()->orderBy('sort_order')->get()
                            ->mapWithKeys(fn (MembershipPlan $p) => [$p->id => $p->name.' ('.$p->duration_days.' hari)'.($p->is_active ? '' : ' — nonaktif')])),
                    Select::make('activation_type')->label('Jenis pemberian')->options(ActivationType::grantOptions())
                        ->default(ActivationType::AdminGrant->value)->required()->native(false),
                    DateTimePicker::make('starts_at')->label('Mulai')->seconds(false)->default(now())->required()
                        ->helperText('Jika pasien masih Premium, periode baru otomatis dimulai setelah periode aktif berakhir.'),
                    TextInput::make('duration_days')->label('Durasi (hari)')->numeric()->integer()->minValue(1)->maxValue(3650)
                        ->helperText('Kosongkan untuk memakai durasi paket, atau isi tanggal berakhir.'),
                    DateTimePicker::make('ends_at')->label('Berakhir (opsional)')->seconds(false)->after('starts_at'),
                    Textarea::make('reason')->label('Alasan pemberian')->required()->maxLength(500)->rows(2),
                    Textarea::make('notes')->label('Catatan internal (opsional)')->maxLength(1000)->rows(2),
                ])
                ->action(function (array $data, Action $action) {
                    try {
                        $sub = app(MembershipService::class)->grant(
                            User::query()->findOrFail($data['user_id']),
                            MembershipPlan::query()->findOrFail($data['membership_plan_id']),
                            auth()->user(),
                            ActivationType::from($data['activation_type']),
                            (string) $data['reason'],
                            startsAt: Carbon::parse($data['starts_at']),
                            endsAt: filled($data['ends_at'] ?? null) ? Carbon::parse($data['ends_at']) : null,
                            durationDays: filled($data['duration_days'] ?? null) ? (int) $data['duration_days'] : null,
                            notes: $data['notes'] ?? null,
                        );
                        Notification::make()->success()->title('Premium diberikan: '.$sub->starts_at->translatedFormat('j M Y').' – '.$sub->ends_at->translatedFormat('j M Y'))->send();
                    } catch (MembershipException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();
                    }
                }),
        ];
    }
}
