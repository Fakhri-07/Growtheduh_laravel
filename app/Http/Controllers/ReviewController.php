<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Public review submission. The record is built from a strict whitelist:
     * visitors can never set status, verification or approval date.
     */
    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real visitors never fill the hidden "website" field.
        if (filled($request->input('website'))) {
            return redirect()->to(route('reviews.index').'#tulis-ulasan')
                ->with('review_sent', true);
        }

        $data = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:60'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'content' => ['required', 'string', 'min:10', 'max:1500'],
            'service_category' => ['nullable', 'string', 'max:120'],
            'claims_client' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
        ], [
            'display_name.required' => 'Nama tampilan wajib diisi.',
            'display_name.min' => 'Nama tampilan minimal 2 karakter.',
            'display_name.max' => 'Nama tampilan maksimal 60 karakter.',
            'rating.required' => 'Pilih rating 1–5.',
            'rating.between' => 'Pilih rating 1–5.',
            'content.required' => 'Ulasan wajib diisi.',
            'content.min' => 'Ulasan minimal 10 karakter.',
            'content.max' => 'Ulasan maksimal 1500 karakter.',
            'consent.accepted' => 'Anda perlu menyetujui publikasi ulasan.',
        ]);

        $review = new Testimonial;
        $review->display_name = trim($data['display_name']);
        $review->rating = (int) $data['rating'];
        $review->content = trim($data['content']);
        $review->service_category = ($data['service_category'] ?? null) ?: null;
        $review->claims_client = (bool) ($data['claims_client'] ?? false);
        $review->consent_publication = true;
        $review->status = 'pending';
        $review->is_verified = false;
        $review->save();

        return redirect()->to(route('reviews.index').'#tulis-ulasan')->with('review_sent', true);
    }
}
