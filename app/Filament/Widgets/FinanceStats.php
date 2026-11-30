<?php

namespace App\Filament\Widgets;

use App\Enums\Counseling\BookingStatus;
use App\Enums\Payments\TransactionStatus;
use App\Enums\Payments\TransactionType;
use App\Filament\Resources\Finance\DoctorEarningResource;
use App\Filament\Resources\Finance\TransactionResource;
use App\Models\CounselingBooking;
use App\Models\DoctorEarning;
use App\Models\RevenueSharingRule;
use App\Models\Transaction;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Platform revenue report (last 30 days). All figures come from SIMULATED
 * payments and are labelled as such. Membership and counseling are separate.
 */
class FinanceStats extends StatsOverviewWidget
{
    protected ?string $heading = 'Pendapatan 30 hari (SIMULASI — bukan uang nyata)';

    protected static ?int $sort = 3;

    protected function getStats(): array
    {
        $since = now()->subDays(30);
        $paid = fn (TransactionType $type) => Transaction::query()->where('type', $type->value)
            ->where('status', TransactionStatus::Paid->value)->where('paid_at', '>=', $since);
        $earnings = DoctorEarning::query()->where('status', 'recorded')->where('calculated_at', '>=', $since);
        $hasGlobalRule = RevenueSharingRule::query()->where('is_active', true)->whereNull('doctor_id')->whereNull('service_id')->exists();

        return [
            Stat::make('Membership (simulasi)', Money::format((clone $paid(TransactionType::Membership))->sum('total')))
                ->description($paid(TransactionType::Membership)->count().' transaksi · termasuk PPN')->color('warning')
                ->url(TransactionResource::getUrl('index')),
            Stat::make('Konseling bruto (simulasi)', Money::format((clone $earnings)->sum('gross_amount')))
                ->description($paid(TransactionType::Counseling)->count().' transaksi')->color('warning')
                ->url(DoctorEarningResource::getUrl('index')),
            Stat::make('Bagian psikolog', Money::format((clone $earnings)->sum('doctor_share')))->description('Tercatat, belum ada pencairan'),
            Stat::make('Bagian GROWTHEDUH', Money::format((clone $earnings)->sum('platform_share')))
                ->description($hasGlobalRule ? 'Dari konseling' : 'Belum ada aturan bagi hasil global!')->color($hasGlobalRule ? 'success' : 'danger'),
            Stat::make('Sesi akan datang', CounselingBooking::query()->where('status', BookingStatus::Confirmed->value)->where('scheduled_at', '>=', now())->count()),
        ];
    }
}
