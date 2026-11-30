<?php

namespace App\Http\Controllers\Doctor;

use App\Enums\Counseling\BookingStatus;
use App\Http\Controllers\Controller;
use App\Services\CounselingService;
use App\Services\MembershipException;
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

        return view('dashboard.doctor', [
            'user' => $user,
            'profile' => $user->doctorProfile,
            // Paid bookings assigned to this psychologist (patients' contact data is not shown).
            'bookings' => $user->doctorBookings()->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Completed->value])
                ->orderByRaw('scheduled_at is null')->orderBy('scheduled_at')->limit(20)->get(),
        ]);
    }

    /** Add / change the meeting link of one of the psychologist's own bookings. */
    public function meeting(Request $request, string $reference, CounselingService $counseling): RedirectResponse
    {
        // Scoped to this psychologist: another psychologist's booking is a 404.
        $booking = $request->user()->doctorBookings()->where('reference', $reference)
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Completed->value])->firstOrFail();

        $data = $request->validateWithBag('meeting', [
            'meeting_platform' => ['nullable', 'in:zoom,google_meet,other'],
            'meeting_url' => ['nullable', 'url:https', 'max:500'],
            'meeting_instructions' => ['nullable', 'string', 'max:1000'],
        ], ['meeting_url.url' => 'Tautan harus berupa URL https:// yang valid.']);

        try {
            $counseling->setMeeting($booking, $request->user(), $data['meeting_platform'] ?? null, $data['meeting_url'] ?? null, $data['meeting_instructions'] ?? null);
        } catch (MembershipException $e) {
            return back()->withErrors(['meeting_url' => $e->getMessage()], 'meeting');
        }

        return back()->with('status', "Tautan konsultasi untuk {$booking->reference} disimpan.");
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
