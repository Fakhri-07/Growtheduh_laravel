<?php

namespace App\Services;

use App\Enums\Counseling\BookingStatus;
use App\Enums\Payments\TransactionStatus;
use App\Models\CounselingBooking;
use App\Models\DoctorEarning;
use App\Models\FinancialActivityLog;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Counseling bookings: eligible psychologists, time slots, booking creation
 * (prices calculated here, never taken from the request), confirmation after
 * payment, admin/doctor actions and the WhatsApp coordination link.
 */
class CounselingService
{
    public function __construct(private MembershipService $memberships) {}

    /** Active, verified psychologists for a service (assigned ones, or all when none are assigned). */
    public function doctorsFor(Service $service): Collection
    {
        $query = User::query()->reviewableDoctors()->with('doctorProfile.teamMember')->orderBy('name');
        if ($service->doctors()->exists()) {
            $query->whereIn('users.id', $service->doctors()->pluck('users.id'));
        }

        return $query->get();
    }

    /** Selectable dates (Y-m-d => label). */
    public function availableDates(): array
    {
        $dates = [];
        $closed = config('counseling.closed_weekdays', [0]);
        for ($i = (int) config('counseling.min_days_ahead', 1); $i <= (int) config('counseling.max_days_ahead', 60); $i++) {
            $day = now()->startOfDay()->addDays($i);
            if (! in_array($day->dayOfWeek, $closed, true)) {
                $dates[$day->toDateString()] = $day->translatedFormat('l, j F Y');
            }
        }

        return $dates;
    }

    /** Free slot times for a psychologist on a date. */
    public function availableSlots(User $doctor, string $date): array
    {
        if (! array_key_exists($date, $this->availableDates())) {
            return [];
        }
        $taken = CounselingBooking::query()->where('doctor_id', $doctor->id)
            ->whereIn('status', BookingStatus::holdingSlot())
            ->whereDate('scheduled_at', $date)
            ->where(fn ($q) => $q->where('status', BookingStatus::Confirmed->value)->orWhere('payment_due_at', '>', now()))
            ->get()->map(fn (CounselingBooking $b) => $b->scheduled_at->format('H:i'))->all();

        return array_values(array_diff(config('counseling.slots', []), $taken));
    }

    /**
     * Creates a pending booking. Price, discount and eligibility are all
     * decided here from the database. Call inside a DB transaction.
     */
    public function createBooking(User $patient, Service $service, User $doctor, string $date, string $time, int $sessions, ?string $notes = null): CounselingBooking
    {
        if (! $patient->isPatient() || ! $patient->is_active) {
            throw new MembershipException('Pemesanan hanya untuk akun pasien yang aktif.');
        }
        $service = Service::query()->whereKey($service->id)->lockForUpdate()->firstOrFail();
        if (! $service->isBookable()) {
            throw new MembershipException('Layanan ini sedang tidak dapat dipesan.');
        }
        if (! $this->doctorsFor($service)->contains('id', $doctor->id)) {
            throw new MembershipException('Psikolog yang dipilih tidak tersedia untuk layanan ini.');
        }
        if ($sessions < 1 || $sessions > max(1, (int) $service->max_sessions)) {
            throw new MembershipException("Jumlah sesi harus antara 1 dan {$service->max_sessions}.");
        }
        User::query()->whereKey($doctor->id)->lockForUpdate()->first(); // serialise slot checks per psychologist
        if (! in_array($time, $this->availableSlots($doctor, $date), true)) {
            throw new MembershipException('Jadwal tersebut sudah tidak tersedia. Silakan pilih jadwal lain.');
        }

        $unit = (float) $service->price_per_session;
        $subtotal = round($unit * $sessions, 2);
        $discount = $this->memberships->discountFor($patient, $service->id, $subtotal);
        $minutes = max(15, (int) $service->session_duration_minutes);
        $window = max(5, (int) (SiteSetting::current()->booking_payment_window_minutes ?? 30));

        $booking = new CounselingBooking;
        $booking->forceFill([
            'reference' => CounselingBooking::newReference(),
            'user_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'service_id' => $service->id,
            'sessions' => $sessions,
            'unit_price' => $unit,
            'subtotal' => $subtotal,
            'discount_amount' => $discount['discount'],
            'total' => $discount['final'],
            'pricing_snapshot' => [
                'service' => ['id' => $service->id, 'title' => $service->title, 'price_per_session' => (string) $service->price_per_session, 'duration_minutes' => $minutes],
                'doctor' => ['id' => $doctor->id, 'name' => $doctor->name, 'specialization' => $doctor->doctorProfile?->specialization],
                'discount' => $discount['benefit'] ? ['benefit_id' => $discount['benefit']->id, 'name' => $discount['benefit']->name, 'summary' => $discount['benefit']->summary()] : null,
                'premium_member' => $this->memberships->isPremium($patient),
            ],
            'scheduled_at' => Carbon::parse("{$date} {$time}"),
            'duration_minutes' => $minutes,
            'status' => BookingStatus::PendingPayment,
            'payment_due_at' => now()->addMinutes($window),
            'patient_notes' => $notes ? mb_substr(trim($notes), 0, 500) : null,
        ])->save();

        return $booking;
    }

    /** Called by PaymentService inside its DB transaction once the payment succeeded. */
    public function confirmPaid(CounselingBooking $booking): void
    {
        $booking->forceFill(['status' => BookingStatus::Confirmed, 'confirmed_at' => now(), 'payment_due_at' => null])->save();
    }

    /** Admin cancellation. A paid booking's (simulated) transaction is marked refunded and its earning reversed. */
    public function cancel(CounselingBooking $booking, User $admin, string $reason): void
    {
        if (! $admin->isAdmin() || trim($reason) === '') {
            throw new MembershipException('Hanya admin yang dapat membatalkan, dan alasan wajib diisi.');
        }

        DB::transaction(function () use ($booking, $admin, $reason) {
            $booking = CounselingBooking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (! in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::Confirmed], true)) {
                throw new MembershipException('Booking ini sudah tidak aktif.');
            }
            $previous = $booking->status->value;
            $booking->forceFill(['status' => BookingStatus::Cancelled, 'cancelled_at' => now(), 'cancellation_reason' => trim($reason), 'cancelled_by' => $admin->id])->save();

            $tx = $booking->transaction()->lockForUpdate()->first();
            if ($tx?->status === TransactionStatus::Paid) {
                $tx->forceFill(['status' => TransactionStatus::Refunded, 'refunded_at' => now()])->save();
                DoctorEarning::query()->where('transaction_id', $tx->id)->update(['status' => 'reversed']);
            } elseif ($tx?->status === TransactionStatus::Pending) {
                $tx->forceFill(['status' => TransactionStatus::Cancelled, 'cancelled_at' => now()])->save();
            }

            FinancialActivityLog::record('booking_cancelled', "Booking {$booking->reference} dibatalkan: ".trim($reason), $booking,
                ['status' => $previous, 'transaction' => $tx?->getOriginal('status')], ['status' => 'cancelled', 'transaction' => $tx?->status?->value], $admin);
        });
    }

    public function complete(CounselingBooking $booking, User $actor): void
    {
        DB::transaction(function () use ($booking, $actor) {
            $booking = CounselingBooking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== BookingStatus::Confirmed) {
                throw new MembershipException('Hanya booking terkonfirmasi yang dapat diselesaikan.');
            }
            $booking->forceFill(['status' => BookingStatus::Completed, 'completed_at' => now()])->save();
            FinancialActivityLog::record('booking_completed', "Booking {$booking->reference} ditandai selesai.", $booking, ['status' => 'confirmed'], ['status' => 'completed'], $actor);
        });
    }

    /** Admin, or the booking's own psychologist, sets the Zoom / Google Meet link (manual, no API). */
    public function setMeeting(CounselingBooking $booking, User $actor, ?string $platform, ?string $url, ?string $instructions): void
    {
        if (! $actor->isAdmin() && $booking->doctor_id !== $actor->id) {
            throw new MembershipException('Anda tidak berwenang mengubah tautan konsultasi ini.');
        }
        if ($url !== null && $url !== '' && ! preg_match('#^https://#i', $url)) {
            throw new MembershipException('Tautan konsultasi harus diawali https://');
        }
        $previous = ['platform' => $booking->meeting_platform, 'url' => $booking->meeting_url];
        $booking->forceFill([
            'meeting_platform' => $url ? ($platform ?: 'other') : null,
            'meeting_url' => $url ?: null,
            'meeting_instructions' => $instructions ? mb_substr(trim($instructions), 0, 1000) : null,
        ])->save();
        FinancialActivityLog::record('meeting_link_updated', "Tautan konsultasi booking {$booking->reference} diperbarui.", $booking,
            $previous, ['platform' => $booking->meeting_platform, 'url' => $booking->meeting_url], $actor);
    }

    /** Pending bookings past their payment deadline → expired (frees the slot). */
    public function expireUnpaid(): int
    {
        $count = 0;
        CounselingBooking::query()->where('status', BookingStatus::PendingPayment->value)->where('payment_due_at', '<=', now())
            ->orderBy('id')->each(function (CounselingBooking $booking) use (&$count) {
                DB::transaction(function () use ($booking, &$count) {
                    $booking = CounselingBooking::query()->whereKey($booking->id)->lockForUpdate()->first();
                    if ($booking?->status !== BookingStatus::PendingPayment) {
                        return;
                    }
                    $booking->forceFill(['status' => BookingStatus::Expired])->save();
                    $booking->transaction()->where('status', TransactionStatus::Pending->value)
                        ->update(['status' => TransactionStatus::Cancelled->value, 'cancelled_at' => now()]);
                    $count++;
                });
            });

        return $count;
    }

    /**
     * Click-to-chat link to the official GROWTHEDUH number (Admin → Pengaturan
     * situs). Only for paid bookings; the message carries the booking
     * reference, psychologist, service and time — no personal patient data.
     */
    public function whatsappUrl(CounselingBooking $booking): ?string
    {
        if (! $booking->canAccessConsultation()) {
            return null;
        }
        $message = "Halo GROWTHEDUH, saya telah menyelesaikan pemesanan konseling (simulasi pembayaran). Kode booking saya: {$booking->reference}. "
            ."Saya ingin mengoordinasikan konsultasi {$booking->serviceName()} bersama {$booking->doctorName()}"
            .($booking->scheduled_at ? ' pada '.$booking->scheduleLabel() : '').'.';

        return WhatsApp::url(SiteSetting::current()->whatsapp_number, $message);
    }
}
