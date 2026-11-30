<?php

namespace App\Http\Controllers\Patient;

use App\Enums\Payments\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\CounselingService;
use App\Services\MembershipException;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * SIMULATED payment page ("Bayar Sekarang") and result. Every action looks
 * the transaction up through the signed-in patient, so another patient's
 * reference is a 404. The request body carries nothing but the CSRF token.
 */
class PaymentController extends Controller
{
    public function show(Request $request, string $reference, CounselingService $counseling): View
    {
        $transaction = $this->find($request, $reference)->load(['subscription', 'booking.doctor.doctorProfile']);

        return view('dashboard.payment', [
            'transaction' => $transaction,
            'booking' => $transaction->booking,
            'whatsappUrl' => $transaction->booking ? $counseling->whatsappUrl($transaction->booking) : null,
        ]);
    }

    public function pay(Request $request, string $reference, PaymentService $payments): RedirectResponse
    {
        $transaction = $this->find($request, $reference);

        try {
            $transaction = $payments->pay($transaction, $request->user());
        } catch (MembershipException $e) {
            return redirect()->route('patient.payments.show', $transaction)->withErrors(['payment' => $e->getMessage()]);
        }

        if (! $transaction->isPaid()) {
            return redirect()->route('patient.payments.show', $transaction)->withErrors(['payment' => 'Pembayaran gagal. Silakan coba lagi.']);
        }

        $message = $transaction->type === TransactionType::Membership
            ? 'Simulasi pembayaran berhasil. Membership Premium Anda sudah aktif.'
            : 'Simulasi pembayaran berhasil. Booking konseling Anda sudah terkonfirmasi.';

        return redirect()->route('patient.payments.show', $transaction)->with('status', $message);
    }

    public function cancel(Request $request, string $reference, PaymentService $payments): RedirectResponse
    {
        $transaction = $this->find($request, $reference);

        try {
            $payments->cancel($transaction, $request->user());
        } catch (MembershipException $e) {
            return redirect()->route('patient.payments.show', $transaction)->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->route($transaction->type === TransactionType::Membership ? 'patient.membership.index' : 'patient.counseling.index')
            ->with('status', 'Transaksi '.$transaction->reference.' dibatalkan.');
    }

    private function find(Request $request, string $reference): Transaction
    {
        return $request->user()->transactions()->where('reference', $reference)->firstOrFail();
    }
}
