<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Patient reviews: write a review about a verified psychologist and see the
 * history of one's OWN reviews (every status). Routes sit behind
 * auth + role:patient, and every query is scoped to the signed-in user.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.reviews', [
            'user' => $user,
            'doctors' => User::query()->reviewableDoctors()->with('doctorProfile')->orderBy('name')->get(),
            'serviceOptions' => Service::query()->published()->pluck('title'),
            'reviews' => $user->reviews()->with('doctor.doctorProfile')->latest()->latest('id')
                ->paginate(5, pageName: 'halaman')->withQueryString(),
        ]);
    }

    /**
     * The record is built from a strict whitelist: the author is always the
     * signed-in patient, status is always "pending" and unverified.
     */
    public function store(Request $request): RedirectResponse
    {
        $back = route('patient.reviews.index').'#riwayat-ulasan';

        // Honeypot: real visitors never fill the hidden "website" field.
        if (filled($request->input('website'))) {
            return redirect()->to($back);
        }

        $data = $request->validate([
            'doctor_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail) {
                if (! User::query()->reviewableDoctors()->whereKey($value)->exists()) {
                    $fail('Pilih psikolog yang tersedia dari daftar.');
                }
            }],
            'display_name' => ['required', 'string', 'min:2', 'max:60'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'content' => ['required', 'string', 'min:10', 'max:1500'],
            'service_category' => ['nullable', 'string', 'max:120'],
            'claims_client' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
        ], [
            'doctor_id.required' => 'Pilih psikolog yang ingin Anda ulas.',
            'doctor_id.integer' => 'Pilih psikolog yang tersedia dari daftar.',
            'display_name.required' => 'Nama tampilan wajib diisi.',
            'display_name.min' => 'Nama tampilan minimal 2 karakter.',
            'display_name.max' => 'Nama tampilan maksimal 60 karakter.',
            'rating.required' => 'Pilih rating 1–5.',
            'rating.integer' => 'Pilih rating 1–5.',
            'rating.between' => 'Pilih rating 1–5.',
            'content.required' => 'Ulasan wajib diisi.',
            'content.min' => 'Ulasan minimal 10 karakter.',
            'content.max' => 'Ulasan maksimal 1500 karakter.',
            'consent.accepted' => 'Anda perlu menyetujui publikasi ulasan.',
        ]);

        $user = $request->user();
        $content = trim($data['content']);

        // Same review sent twice (double click, resubmitted form) → keep one.
        $duplicate = $user->reviews()
            ->where('doctor_id', $data['doctor_id'])
            ->where('content', $content)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if (! $duplicate) {
            $review = new Testimonial;
            $review->forceFill([
                'user_id' => $user->id,
                'doctor_id' => (int) $data['doctor_id'],
                'display_name' => Str::squish($data['display_name']),
                'rating' => (int) $data['rating'],
                'content' => $content,
                'service_category' => ($data['service_category'] ?? null) ?: null,
                'claims_client' => (bool) ($data['claims_client'] ?? false),
                'consent_publication' => true,
                'status' => 'pending',
                'is_verified' => false,
                'approved_at' => null,
            ])->save();
        }

        return redirect()->to($back)
            ->with('status', 'Terima kasih! Ulasan Anda tersimpan dan akan ditinjau tim GROWTHEDUH sebelum ditampilkan di website.');
    }
}
