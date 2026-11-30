<?php

namespace App\Filament\Widgets;

use App\Enums\Membership\RequestStatus;
use App\Enums\Membership\SubscriptionStatus;
use App\Enums\Role;
use App\Filament\Resources\Membership\MembershipRequestResource;
use App\Filament\Resources\Membership\SubscriptionResource;
use App\Models\MembershipRequest;
use App\Models\Subscription;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Membership counts. No revenue figures: there are no payments in this phase. */
class MembershipStats extends StatsOverviewWidget
{
    protected ?string $heading = 'Membership';

    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $premium = Subscription::query()->current()->distinct()->count('user_id');
        $patients = User::query()->where('role', Role::Patient->value)->count();
        $pending = MembershipRequest::query()->where('status', RequestStatus::Pending->value)->count();
        $expired = Subscription::query()->where(fn ($q) => $q->where('status', SubscriptionStatus::Expired->value)
            ->orWhere(fn ($q) => $q->where('status', SubscriptionStatus::Active->value)->where('ends_at', '<=', now())))->count();
        $recent = Subscription::query()->where('created_at', '>=', now()->subDays(30))->count();

        return [
            Stat::make('Free Member', max(0, $patients - $premium)),
            Stat::make('Premium aktif', $premium)->url(SubscriptionResource::getUrl('index')),
            Stat::make('Pengajuan menunggu', $pending)->color($pending ? 'warning' : 'success')
                ->url(MembershipRequestResource::getUrl('index')),
            Stat::make('Periode berakhir', $expired),
            Stat::make('Aktivasi 30 hari terakhir', $recent)->description('Termasuk pemberian admin (bukan pendapatan)'),
        ];
    }
}
