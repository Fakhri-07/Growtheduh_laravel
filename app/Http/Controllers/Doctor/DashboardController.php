<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Support\AccountRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Psychologist area. Doctors edit their name, phone and photo; specialization,
 * STR/SIP number and verification are managed by an admin in /admin.
 */
class DashboardController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load('doctorProfile.teamMember');

        return view('dashboard.doctor', ['user' => $user, 'profile' => $user->doctorProfile]);
    }

    /** Shown to doctors whose account is not (yet) approved. */
    public function pending(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isVerifiedDoctor()) {
            return redirect()->route('doctor.dashboard');
        }

        return view('dashboard.doctor-pending', [
            'user' => $user,
            'profile' => $user->doctorProfile ?? $user->doctorProfile()->make(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['phone' => AccountRules::normalizePhone($request->input('phone'))]);

        $data = $request->validateWithBag('updateProfile', [
            'name' => AccountRules::name(),
            'email' => AccountRules::email($user->id),
            'phone' => AccountRules::phone(),
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ], AccountRules::messages());

        DB::transaction(function () use ($request, $user, $data) {
            $user->update(['name' => trim($data['name']), 'email' => strtolower($data['email'])]);

            $profile = $user->doctorProfile()->firstOrNew();
            $profile->phone = $data['phone'] ?? null;
            if ($request->hasFile('photo')) {
                $profile->photo_path = $request->file('photo')->store('doctors', 'uploads');
            } elseif ($request->boolean('remove_photo')) {
                $profile->photo_path = null;
            }
            $profile->save(); // CleansUpUploads deletes the replaced file.
        });

        return back()->with('status', 'Profil Anda berhasil diperbarui.');
    }
}
