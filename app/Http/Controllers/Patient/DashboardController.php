<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Services\MembershipService;
use App\Support\AccountRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Patient area: dashboard and own-profile editing. */
class DashboardController extends Controller
{
    public function show(Request $request, MembershipService $memberships): View
    {
        $user = $request->user();

        return view('dashboard.patient', [
            'user' => $user,
            'profile' => $user->patientProfile ?? $user->patientProfile()->make(),
            'membershipLevel' => $memberships->level($user),
            'subscription' => $memberships->currentSubscription($user),
            'nextBooking' => $user->counselingBookings()->where('status', 'confirmed')->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->first(),
            'transactionCount' => $user->transactions()->count(),
            'reviewCount' => $user->reviews()->count(),
            'latestReview' => $user->reviews()->with('doctor')->latest()->latest('id')->first(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['phone' => AccountRules::normalizePhone($request->input('phone'))]);

        $data = $request->validateWithBag('updateProfile', [
            'name' => AccountRules::name(),
            'email' => AccountRules::email($user->id),
            'phone' => AccountRules::phone(required: true),
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'city' => ['nullable', 'string', 'max:100'],
        ], AccountRules::messages());

        DB::transaction(function () use ($user, $data) {
            $user->update(['name' => trim($data['name']), 'email' => strtolower($data['email'])]);
            $user->patientProfile()->updateOrCreate([], [
                'phone' => $data['phone'],
                'birth_date' => $data['birth_date'] ?? null,
                'city' => filled($data['city'] ?? null) ? trim($data['city']) : null,
            ]);
        });

        return back()->with('status', 'Profil Anda berhasil diperbarui.');
    }
}
