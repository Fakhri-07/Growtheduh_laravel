<?php

namespace App\Services;

use App\Enums\Membership\ActivationType;
use App\Enums\Membership\BenefitType;
use App\Enums\Membership\MembershipLevel;
use App\Enums\Membership\RequestStatus;
use App\Enums\Membership\SubscriptionStatus;
use App\Models\Article;
use App\Models\MembershipActivityLog;
use App\Models\MembershipBenefit;
use App\Models\MembershipPlan;
use App\Models\MembershipRequest;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\MembershipNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The single place that decides and changes membership.
 *
 * - Entitlements are computed from the database on every call (status +
 *   date window), so an expired period never grants Premium even if the
 *   scheduled expiry job has not run yet.
 * - Only administrators activate Premium (approval or direct grant). There
 *   is no payment in this phase; a future payment flow would call grant()
 *   with its own ActivationType.
 * - Every change runs in a transaction and writes an activity log.
 */
class MembershipService
{
    // ------------------------------------------------------------- entitlements

    public function currentSubscription(?User $user): ?Subscription
    {
        if (! $user?->isPatient()) {
            return null;
        }

        return $user->subscriptions()->current()->with('plan')->orderByDesc('ends_at')->first();
    }

    public function isPremium(?User $user): bool
    {
        return $this->currentSubscription($user) !== null;
    }

    public function level(?User $user): MembershipLevel
    {
        return $this->isPremium($user) ? MembershipLevel::Premium : MembershipLevel::Free;
    }

    /** End of the patient's last valid Premium period (renewals stack after it). */
    public function validUntil(User $user): ?Carbon
    {
        $end = $user->subscriptions()->valid()->max('ends_at');

        return $end ? Carbon::parse($end) : null;
    }

    /** Active benefits of the patient's current Premium plan. */
    public function benefits(?User $user): Collection
    {
        $subscription = $this->currentSubscription($user);
        if (! $subscription) {
            return collect();
        }

        return MembershipBenefit::query()->currentlyActive()->forPlan($subscription->membership_plan_id)
            ->orderBy('sort_order')->get();
    }

    public function hasBenefit(?User $user, BenefitType $type): bool
    {
        return $type->isSupported() && $this->benefits($user)->contains(fn (MembershipBenefit $b) => $b->benefit_type === $type);
    }

    /** Premium-only articles need an active "exclusive content" benefit. */
    public function canReadArticle(?User $user, Article $article): bool
    {
        return ! $article->is_premium || $this->hasBenefit($user, BenefitType::ExclusiveContent);
    }

    /**
     * Best Premium discount for a service at a given base amount, computed on
     * the server. Returns ['discount' => float, 'final' => float, 'benefit' => ?MembershipBenefit].
     * (Not applied anywhere yet: services have no online checkout in this phase.)
     */
    public function discountFor(?User $user, ?int $serviceId, float $amount): array
    {
        $best = null;
        $discount = 0.0;
        foreach ($this->benefits($user) as $benefit) {
            if ($benefit->benefit_type !== BenefitType::ServiceDiscount || ! $benefit->appliesToService($serviceId)) {
                continue;
            }
            $value = $benefit->discountOn($amount);
            if ($value > $discount) {
                [$discount, $best] = [$value, $benefit];
            }
        }

        return ['discount' => $discount, 'final' => round(max(0, $amount - $discount), 2), 'benefit' => $best];
    }

    // ---------------------------------------------------------- patient actions

    public function requestUpgrade(User $patient, MembershipPlan $plan): MembershipRequest
    {
        $this->ensurePatient($patient);

        $request = DB::transaction(function () use ($patient, $plan) {
            User::query()->whereKey($patient->id)->lockForUpdate()->first(); // serialise this patient's requests
            $plan = MembershipPlan::query()->whereKey($plan->id)->first();

            if (! $plan || ! $plan->is_active) {
                throw new MembershipException('Paket membership ini sedang tidak tersedia.');
            }
            $duplicate = $patient->membershipRequests()->where('membership_plan_id', $plan->id)
                ->where('status', RequestStatus::Pending->value)->exists();
            if ($duplicate) {
                throw new MembershipException('Anda sudah memiliki pengajuan yang menunggu tinjauan untuk paket ini.');
            }

            $request = new MembershipRequest;
            $request->forceFill([
                'user_id' => $patient->id,
                'membership_plan_id' => $plan->id,
                'plan_snapshot' => $plan->snapshot(),
                'status' => RequestStatus::Pending,
                'requested_at' => now(),
            ])->save();

            $this->log($patient, 'request_submitted', "Mengajukan {$plan->name}.", request: $request, new: ['status' => 'pending', 'plan' => $plan->name]);

            return $request;
        });

        $this->notify($patient, 'request_submitted', 'Pengajuan membership diterima',
            "Pengajuan {$request->planName()} Anda sudah kami terima dan akan ditinjau oleh admin GROWTHEDUH. Membership Anda belum berubah sampai pengajuan disetujui.");

        return $request;
    }

    public function cancelRequest(User $patient, MembershipRequest $request): void
    {
        DB::transaction(function () use ($patient, $request) {
            $request = MembershipRequest::query()->whereKey($request->id)->where('user_id', $patient->id)->lockForUpdate()->firstOrFail();
            if ($request->status !== RequestStatus::Pending) {
                throw new MembershipException('Hanya pengajuan yang masih menunggu yang dapat dibatalkan.');
            }
            $request->forceFill(['status' => RequestStatus::Cancelled])->save();
            $this->log($patient, 'request_cancelled', "Membatalkan pengajuan {$request->planName()}.", request: $request,
                previous: ['status' => 'pending'], new: ['status' => 'cancelled']);
        });
    }

    // ------------------------------------------------------------ admin actions

    /** Approve = administrator grant of Premium (not a payment confirmation). */
    public function approve(MembershipRequest $request, User $admin): Subscription
    {
        $this->ensureAdmin($admin);

        [$subscription, $renewal] = DB::transaction(function () use ($request, $admin) {
            $request = MembershipRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($request->status !== RequestStatus::Pending) {
                throw new MembershipException('Pengajuan ini sudah diproses sebelumnya.');
            }
            $patient = User::query()->whereKey($request->user_id)->lockForUpdate()->first();
            $plan = $request->plan;
            if (! $patient || ! $patient->isPatient() || ! $patient->is_active) {
                throw new MembershipException('Akun pasien tidak valid atau tidak aktif.');
            }
            if (! $plan) {
                throw new MembershipException('Paket membership pada pengajuan ini sudah tidak ada.');
            }

            [$subscription, $renewal] = $this->createSubscription($patient, $plan, $admin, ActivationType::AdminGrant,
                reason: 'Pengajuan #'.$request->id.' disetujui admin.', request: $request);

            $request->forceFill(['status' => RequestStatus::Approved, 'reviewed_by' => $admin->id, 'reviewed_at' => now()])->save();
            $this->log($patient, 'request_approved', "Pengajuan {$plan->name} disetujui; Premium {$this->period($subscription)}.",
                admin: $admin, subscription: $subscription, request: $request, previous: ['status' => 'pending'], new: ['status' => 'approved']);

            return [$subscription, $renewal];
        });

        $this->notify($subscription->patient, $renewal ? 'renewed' : 'request_approved',
            $renewal ? 'Membership Premium diperpanjang' : 'Membership Premium aktif',
            ($renewal ? 'Pengajuan perpanjangan Anda disetujui admin. ' : 'Pengajuan Anda disetujui admin. ')
            ."{$subscription->planName()} berlaku {$this->period($subscription)}.");

        return $subscription;
    }

    public function reject(MembershipRequest $request, User $admin, string $reason): void
    {
        $this->ensureAdmin($admin);
        $reason = trim($reason);
        if ($reason === '') {
            throw new MembershipException('Alasan penolakan wajib diisi.');
        }

        $request = DB::transaction(function () use ($request, $admin, $reason) {
            $request = MembershipRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($request->status !== RequestStatus::Pending) {
                throw new MembershipException('Pengajuan ini sudah diproses sebelumnya.');
            }
            $request->forceFill(['status' => RequestStatus::Rejected, 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'rejection_reason' => $reason])->save();
            $this->log($request->patient, 'request_rejected', "Pengajuan {$request->planName()} ditolak: {$reason}", admin: $admin, request: $request,
                previous: ['status' => 'pending'], new: ['status' => 'rejected', 'reason' => $reason]);

            return $request;
        });

        $this->notify($request->patient, 'request_rejected', 'Pengajuan membership belum disetujui',
            "Pengajuan {$request->planName()} Anda belum dapat disetujui. Alasan: {$reason}");
    }

    /**
     * Direct grant by an administrator (promotion, complimentary, testing…).
     * Give either $endsAt or $durationDays; defaults to the plan duration.
     */
    public function grant(User $patient, MembershipPlan $plan, User $admin, ActivationType $type, string $reason,
        ?CarbonInterface $startsAt = null, ?CarbonInterface $endsAt = null, ?int $durationDays = null, ?string $notes = null): Subscription
    {
        $this->ensureAdmin($admin);
        $this->ensurePatient($patient);
        if (! $type->isGrant()) {
            throw new MembershipException('Pemberian admin tidak boleh dicatat sebagai pembelian.');
        }
        if (trim($reason) === '') {
            throw new MembershipException('Alasan pemberian membership wajib diisi.');
        }

        [$subscription] = DB::transaction(function () use ($patient, $plan, $admin, $type, $reason, $startsAt, $endsAt, $durationDays, $notes) {
            User::query()->whereKey($patient->id)->lockForUpdate()->first();

            return $this->createSubscription($patient, $plan, $admin, $type, trim($reason), $startsAt, $endsAt, $durationDays, $notes);
        });

        $this->notify($patient, 'activated', 'Membership Premium diberikan',
            "Admin GROWTHEDUH memberikan {$subscription->planName()} untuk Anda, berlaku {$this->period($subscription)}.");

        return $subscription;
    }

    /**
     * Premium bought by the patient (paid transaction — SIMULATED in this
     * phase). Must run inside the caller's DB transaction (PaymentService),
     * which has already locked the transaction row. No admin involved.
     */
    public function activatePurchase(Transaction $transaction): Subscription
    {
        $patient = User::query()->whereKey($transaction->user_id)->lockForUpdate()->firstOrFail();
        $plan = MembershipPlan::query()->whereKey($transaction->membership_plan_id)->first();
        if (! $plan) {
            throw new MembershipException('Paket membership pada transaksi ini sudah tidak ada.');
        }

        [$subscription, $renewal] = $this->createSubscription($patient, $plan, null, ActivationType::Purchase,
            'Pembelian '.$transaction->reference.' (simulasi pembayaran)', durationDays: (int) ($transaction->item_snapshot['duration_days'] ?? $plan->duration_days));
        // Price snapshot = what the patient was charged, not the current plan price.
        $subscription->forceFill(['amount' => $transaction->total, 'plan_snapshot' => $transaction->item_snapshot])->save();

        DB::afterCommit(fn () => $this->notify($patient, $renewal ? 'renewed' : 'activated',
            $renewal ? 'Membership Premium diperpanjang' : 'Membership Premium aktif',
            "{$subscription->planName()} aktif {$this->period($subscription)} (transaksi {$transaction->reference}, simulasi pembayaran)."));

        return $subscription;
    }

    /** Admin changes when a Premium period ends (audited). */
    public function adjustEndDate(Subscription $subscription, User $admin, CarbonInterface $endsAt, string $reason): void
    {
        $this->ensureAdmin($admin);
        if (trim($reason) === '') {
            throw new MembershipException('Alasan perubahan wajib diisi.');
        }

        DB::transaction(function () use ($subscription, $admin, $endsAt, $reason) {
            $subscription = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if ($subscription->status !== SubscriptionStatus::Active) {
                throw new MembershipException('Hanya membership aktif yang dapat diubah.');
            }
            if (Carbon::instance($endsAt)->lte($subscription->starts_at)) {
                throw new MembershipException('Tanggal berakhir harus setelah tanggal mulai.');
            }
            $previous = $subscription->ends_at->toDateTimeString();
            $subscription->forceFill(['ends_at' => $endsAt, 'reminders_sent' => null])->save();
            $this->log($subscription->patient, 'subscription_end_adjusted',
                "Tanggal berakhir {$subscription->planName()} diubah dari {$previous} ke {$subscription->ends_at->toDateTimeString()}: ".trim($reason),
                admin: $admin, subscription: $subscription, previous: ['ends_at' => $previous], new: ['ends_at' => $subscription->ends_at->toDateTimeString()]);
        });
    }

    /** Ends a Premium period early (kept in history). */
    public function cancelSubscription(Subscription $subscription, User $admin, string $reason): void
    {
        $this->ensureAdmin($admin);
        if (trim($reason) === '') {
            throw new MembershipException('Alasan pembatalan wajib diisi.');
        }

        DB::transaction(function () use ($subscription, $admin, $reason) {
            $subscription = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if ($subscription->status !== SubscriptionStatus::Active) {
                throw new MembershipException('Membership ini sudah tidak aktif.');
            }
            $subscription->forceFill(['status' => SubscriptionStatus::Cancelled])->save();
            $this->log($subscription->patient, 'subscription_cancelled', "Membership {$subscription->planName()} dibatalkan: ".trim($reason),
                admin: $admin, subscription: $subscription, previous: ['status' => 'active'], new: ['status' => 'cancelled']);
        });
    }

    // ---------------------------------------------------------------- lifecycle

    /** Marks ended periods "expired" and tells patients whose Premium has lapsed. */
    public function expireDue(): int
    {
        $count = 0;
        Subscription::query()->where('status', SubscriptionStatus::Active->value)->where('ends_at', '<=', now())
            ->with('patient')->orderBy('id')->each(function (Subscription $subscription) use (&$count) {
                $subscription->forceFill(['status' => SubscriptionStatus::Expired])->save();
                $this->log($subscription->patient, 'subscription_expired', "Membership {$subscription->planName()} berakhir.",
                    subscription: $subscription, previous: ['status' => 'active'], new: ['status' => 'expired']);
                $count++;

                // Notify once, and only if no other Premium period continues.
                if (! $subscription->expired_notified_at && ! $this->validUntil($subscription->patient)) {
                    $this->notify($subscription->patient, 'expired', 'Membership Premium berakhir',
                        "{$subscription->planName()} Anda berakhir pada {$subscription->ends_at->translatedFormat('j F Y')}. Akun Anda kembali menjadi Free Member. Anda dapat mengajukan Premium kembali kapan saja.");
                    $subscription->forceFill(['expired_notified_at' => now()])->save();
                }
            });

        return $count;
    }

    /** Reminders N days before the LAST valid period ends; each day-mark sent once. */
    public function sendExpiryReminders(?array $days = null): int
    {
        $days = collect($days ?? config('membership.reminder_days', [7, 3]))->map(fn ($d) => (int) $d)->filter()->sortDesc()->values();
        $sent = 0;

        Subscription::query()->valid()->where('starts_at', '<=', now())->with('patient')->orderBy('id')
            ->each(function (Subscription $subscription) use ($days, &$sent) {
                if ($this->validUntil($subscription->patient)?->gt($subscription->ends_at)) {
                    return; // a renewal follows; no reminder needed
                }
                $daysLeft = (int) ceil(now()->diffInSeconds($subscription->ends_at) / 86400);
                $mark = $days->filter(fn (int $d) => $daysLeft <= $d)->min();
                $already = $subscription->reminders_sent ?? [];
                if ($mark === null || in_array($mark, $already, true)) {
                    return;
                }

                $this->notify($subscription->patient, 'expiring', 'Membership Premium segera berakhir',
                    "{$subscription->planName()} Anda berakhir pada {$subscription->ends_at->translatedFormat('j F Y')} ({$daysLeft} hari lagi). Ajukan perpanjangan dari halaman membership bila ingin melanjutkan.");
                $subscription->forceFill(['reminders_sent' => array_values(array_unique([...$already, ...$days->filter(fn ($d) => $d >= $mark)->all()]))])->save();
                $sent++;
            });

        return $sent;
    }

    // ----------------------------------------------------------------- internal

    /** @return array{0: Subscription, 1: bool} subscription and whether it extends a valid period */
    private function createSubscription(User $patient, MembershipPlan $plan, ?User $admin, ActivationType $type, string $reason,
        ?CarbonInterface $startsAt = null, ?CarbonInterface $endsAt = null, ?int $durationDays = null, ?string $notes = null,
        ?MembershipRequest $request = null): array
    {
        $validUntil = $this->validUntil($patient);
        $renewal = $validUntil !== null;

        $requestedStart = Carbon::instance($startsAt ?? now());
        if ($endsAt && Carbon::instance($endsAt)->lte($requestedStart)) {
            throw new MembershipException('Tanggal berakhir harus setelah tanggal mulai.');
        }
        $days = $durationDays ?? $plan->duration_days;
        if (! $endsAt && $days < 1) {
            throw new MembershipException('Durasi membership minimal 1 hari.');
        }

        // Renewal before expiry keeps the remaining time: the new period starts
        // when the current one ends, keeping the requested length.
        $start = $validUntil && $requestedStart->lt($validUntil) ? $validUntil->copy() : $requestedStart->copy();
        $end = $endsAt
            ? $start->copy()->add($requestedStart->diff(Carbon::instance($endsAt)))
            : $start->copy()->addDays($days);

        $subscription = new Subscription;
        $subscription->forceFill([
            'user_id' => $patient->id,
            'membership_plan_id' => $plan->id,
            'membership_request_id' => $request?->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => $start,
            'ends_at' => $end,
            'amount' => $plan->price,
            'plan_snapshot' => $plan->snapshot(),
            'activation_type' => $type,
            'activated_by' => $admin?->id,
            'activation_reason' => $reason,
            'notes' => $notes,
        ])->save();

        $this->log($patient, $renewal ? 'subscription_renewed' : 'subscription_activated',
            ($renewal ? 'Perpanjangan ' : 'Aktivasi ')."{$plan->name} ({$type->label()}) {$this->period($subscription)}. Alasan: {$reason}",
            admin: $admin, subscription: $subscription, request: $request,
            previous: ['valid_until' => $validUntil?->toDateTimeString()],
            new: ['plan' => $plan->name, 'starts_at' => $start->toDateTimeString(), 'ends_at' => $end->toDateTimeString(), 'activation_type' => $type->value]);

        return [$subscription, $renewal];
    }

    private function period(Subscription $s): string
    {
        return $s->starts_at->translatedFormat('j F Y').' – '.$s->ends_at->translatedFormat('j F Y');
    }

    private function log(User $patient, string $action, string $description, ?User $admin = null, ?Subscription $subscription = null,
        ?MembershipRequest $request = null, ?array $previous = null, ?array $new = null): void
    {
        $log = new MembershipActivityLog;
        $log->forceFill([
            'user_id' => $patient->id,
            'subscription_id' => $subscription?->id,
            'membership_request_id' => $request?->id,
            'admin_id' => $admin?->id,
            'action' => $action,
            'description' => mb_substr($description, 0, 500),
            'previous_values' => $previous,
            'new_values' => $new,
        ])->save();
    }

    private function notify(User $patient, string $event, string $title, string $message): void
    {
        $patient->notify(new MembershipNotification($event, $title, $message));
    }

    private function ensureAdmin(User $admin): void
    {
        if (! $admin->isAdmin() || ! $admin->is_active) {
            throw new MembershipException('Hanya admin yang dapat mengelola membership.');
        }
    }

    private function ensurePatient(User $patient): void
    {
        if (! $patient->isPatient() || ! $patient->is_active) {
            throw new MembershipException('Membership hanya untuk akun pasien yang aktif.');
        }
    }
}
