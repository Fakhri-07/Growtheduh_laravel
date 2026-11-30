<?php

namespace App\Http\Controllers\Patient;

use App\Enums\Membership\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use App\Notifications\MembershipNotification;
use App\Services\MembershipException;
use App\Services\MembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Patient membership page. Patients can only VIEW their membership and
 * SUBMIT / CANCEL their own requests — activation is an admin decision.
 * No payment happens here.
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
            'validUntil' => $this->memberships->validUntil($user),
            'myBenefits' => $this->memberships->benefits($user),
            'plans' => $plans,
            'planBenefits' => $plans->mapWithKeys(fn (MembershipPlan $p) => [$p->id => $p->activeBenefits()]),
            'pendingPlanIds' => $user->membershipRequests()->where('status', RequestStatus::Pending->value)->pluck('membership_plan_id')->all(),
            'requests' => $user->membershipRequests()->latest('requested_at')->latest('id')->paginate(5, ['*'], 'pengajuan')->withQueryString(),
            'subscriptions' => $user->subscriptions()->orderByDesc('starts_at')->orderByDesc('id')->paginate(5, ['*'], 'riwayat')->withQueryString(),
            'notifications' => $user->notifications()->where('type', MembershipNotification::class)->latest()->limit(5)->get(),
            'freeFeatures' => config('membership.free_features', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['membership_plan_id' => ['required', 'integer']],
            ['membership_plan_id.required' => 'Pilih paket membership.', 'membership_plan_id.integer' => 'Paket membership tidak valid.'],
        );

        $plan = MembershipPlan::query()->find($data['membership_plan_id']);
        if (! $plan) {
            return back()->withErrors(['membership_plan_id' => 'Paket membership tidak ditemukan.']);
        }

        try {
            $this->memberships->requestUpgrade($request->user(), $plan);
        } catch (MembershipException $e) {
            return back()->withErrors(['membership_plan_id' => $e->getMessage()]);
        }

        return redirect()->to(route('patient.membership.index').'#pengajuan')
            ->with('status', 'Pengajuan '.$plan->name.' terkirim. Admin GROWTHEDUH akan meninjau pengajuan Anda; membership Anda belum berubah sampai disetujui.');
    }

    public function cancel(Request $request, int $membershipRequest): RedirectResponse
    {
        // Scoped to the signed-in patient: another patient's id is a 404.
        $item = $request->user()->membershipRequests()->findOrFail($membershipRequest);

        try {
            $this->memberships->cancelRequest($request->user(), $item);
        } catch (MembershipException $e) {
            return back()->withErrors(['membership_plan_id' => $e->getMessage()]);
        }

        return redirect()->to(route('patient.membership.index').'#pengajuan')->with('status', 'Pengajuan dibatalkan.');
    }
}
