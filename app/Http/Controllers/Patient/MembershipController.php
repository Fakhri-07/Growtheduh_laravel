<?php

namespace App\Http\Controllers\Patient;

use App\Enums\Payments\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use App\Notifications\MembershipNotification;
use App\Services\MembershipException;
use App\Services\MembershipService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Patient membership: status, plans and one-time Premium purchase through
 * the SIMULATED payment page. The patient never sends a price, level or
 * expiry — only the id of the plan they want to buy.
 */
class MembershipController extends Controller
{
    public function __construct(private MembershipService $memberships) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $current = $this->memberships->currentSubscription($user);
        $plans = MembershipPlan::query()->available()->get();

        return view('dashboard.membership', [
            'user' => $user,
            'current' => $current,
            'level' => $this->memberships->level($user),
            'hasHistory' => $user->subscriptions()->exists(),
            'validUntil' => $this->memberships->validUntil($user),
            'myBenefits' => $this->memberships->benefits($user),
            'plans' => $plans,
            'planBenefits' => $plans->mapWithKeys(fn (MembershipPlan $p) => [$p->id => $p->activeBenefits()]),
            'subscriptions' => $user->subscriptions()->orderByDesc('starts_at')->orderByDesc('id')->paginate(5, ['*'], 'riwayat')->withQueryString(),
            'purchases' => $user->transactions()->where('type', TransactionType::Membership->value)->latest()->limit(5)->get(),
            'notifications' => $user->notifications()->where('type', MembershipNotification::class)->latest()->limit(5)->get(),
            'freeFeatures' => config('membership.free_features', []),
        ]);
    }

    /** "Langganan" → pending transaction → simulated payment page. */
    public function checkout(Request $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate(['membership_plan_id' => ['required', 'integer']], [
            'membership_plan_id.required' => 'Pilih paket membership.',
            'membership_plan_id.integer' => 'Paket membership tidak valid.',
        ]);
        $plan = MembershipPlan::query()->find($data['membership_plan_id']);
        if (! $plan) {
            return back()->withErrors(['membership_plan_id' => 'Paket membership tidak ditemukan.']);
        }

        try {
            $transaction = $payments->checkoutMembership($request->user(), $plan);
        } catch (MembershipException $e) {
            return back()->withErrors(['membership_plan_id' => $e->getMessage()]);
        }

        return redirect()->route('patient.payments.show', $transaction);
    }
}
