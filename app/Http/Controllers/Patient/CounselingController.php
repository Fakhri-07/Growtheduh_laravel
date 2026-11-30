<?php

namespace App\Http\Controllers\Patient;

use App\Enums\Counseling\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Services\CounselingService;
use App\Services\MembershipException;
use App\Services\MembershipService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Counseling booking for patients: choose service → psychologist → date and
 * time → summary → simulated payment. The patient only sends ids, a date, a
 * slot time, the number of sessions and an optional note; prices and
 * eligibility are decided on the server.
 */
class CounselingController extends Controller
{
    public function __construct(private CounselingService $counseling) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.counseling.index', [
            'services' => Service::query()->bookable()->get(),
            'bookings' => $user->counselingBookings()->with(['transaction'])->latest()->latest('id')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->paginate(6, ['*'], 'halaman')->withQueryString(),
            'statusFilter' => $request->query('status'),
        ]);
    }

    /** Step-by-step booking form (GET parameters keep each step selectable without JS). */
    public function create(Request $request, MembershipService $memberships): View|RedirectResponse
    {
        $services = Service::query()->bookable()->get();
        $service = $services->firstWhere('slug', $request->query('layanan'));
        $doctors = $service ? $this->counseling->doctorsFor($service) : collect();
        $doctor = $doctors->firstWhere('id', (int) $request->query('psikolog'));
        $dates = $this->counseling->availableDates();
        $date = array_key_exists((string) $request->query('tanggal'), $dates) ? (string) $request->query('tanggal') : null;
        $sessions = $service ? min(max(1, (int) $request->query('sesi', 1)), max(1, $service->max_sessions)) : 1;

        $preview = null;
        if ($service) {
            $subtotal = round((float) $service->price_per_session * $sessions, 2);
            $preview = ['subtotal' => $subtotal] + $memberships->discountFor($request->user(), $service->id, $subtotal);
        }

        return view('dashboard.counseling.create', [
            'services' => $services,
            'service' => $service,
            'doctors' => $doctors,
            'doctor' => $doctor,
            'dates' => $dates,
            'date' => $date,
            'slots' => $doctor && $date ? $this->counseling->availableSlots($doctor, $date) : [],
            'sessions' => $sessions,
            'preview' => $preview,
            'isPremium' => $memberships->isPremium($request->user()),
        ]);
    }

    public function store(Request $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer'],
            'doctor_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'sessions' => ['required', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'service_id.required' => 'Pilih layanan konseling.',
            'doctor_id.required' => 'Pilih psikolog.',
            'date.required' => 'Pilih tanggal konsultasi.',
            'time.required' => 'Pilih jam konsultasi.',
            'sessions.*' => 'Jumlah sesi tidak valid.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $service = Service::query()->find($data['service_id']);
        $doctor = User::query()->find($data['doctor_id']);
        if (! $service || ! $doctor) {
            return back()->withInput()->withErrors(['booking' => 'Layanan atau psikolog tidak ditemukan.']);
        }

        try {
            $transaction = $payments->checkoutCounseling($request->user(), $service, $doctor, $data['date'], $data['time'], (int) $data['sessions'], $data['notes'] ?? null);
        } catch (MembershipException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('patient.payments.show', $transaction);
    }

    public function show(Request $request, string $reference): View
    {
        $booking = $request->user()->counselingBookings()->where('reference', $reference)->with(['transaction', 'doctor.doctorProfile'])->firstOrFail();

        return view('dashboard.counseling.show', [
            'booking' => $booking,
            'whatsappUrl' => $this->counseling->whatsappUrl($booking),
            'statuses' => BookingStatus::cases(),
        ]);
    }
}
