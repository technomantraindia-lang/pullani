<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Support\TransactionReferenceChecker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        $payments = Payment::with(['booking.payments', 'booking.package', 'customer'])->orderByDesc('created_at')->get();
        $bookings = Booking::with('customer')->orderByDesc('created_at')->get();

        return view('payments.index', compact('payments', 'bookings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $booking = Booking::findOrFail($data['booking_id']);
        $data['customer_id'] = $booking->customer_id;
        $data['received_by'] = $request->user()->id;

        Payment::create($data);

        return redirect()->to($request->input('_redirect') ?: route('payments.index'))
            ->with('success', 'Payment recorded.');
    }

    public function checkTransactionReference(Request $request): JsonResponse
    {
        $reference = trim((string) $request->query('reference', ''));
        $ignoreType = $request->query('ignore_type') ? (string) $request->query('ignore_type') : null;
        $ignoreId = $request->query('ignore_id') ? trim((string) $request->query('ignore_id')) : null;

        $duplicate = TransactionReferenceChecker::findDuplicate($reference, $ignoreType, $ignoreId);

        return response()->json([
            'duplicate' => $duplicate !== null,
            'message' => $duplicate ? TransactionReferenceChecker::DUPLICATE_MESSAGE : '',
            'detail' => $duplicate['detail'] ?? null,
        ]);
    }

    public function update(Request $request, Payment $payment): RedirectResponse
    {
        $oldBooking = $payment->booking;
        $data = $this->validated($request, $payment);
        $booking = Booking::findOrFail($data['booking_id']);
        $data['customer_id'] = $booking->customer_id;

        $payment->update($data);

        if ($oldBooking && $oldBooking->id !== $booking->id) {
            $oldBooking->recalculatePayments();
        }

        return redirect()->route('payments.index')->with('success', 'Payment updated.');
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $payment->delete();

        return redirect()->route('payments.index')->with('success', 'Payment deleted.');
    }

    private function validated(Request $request, ?Payment $ignorePayment = null): array
    {
        $data = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['transaction_reference'] = trim((string) ($data['transaction_reference'] ?? '')) ?: null;
        TransactionReferenceChecker::assertUnique(
            $data['transaction_reference'],
            'transaction_reference',
            'payment',
            $ignorePayment?->id ? (string) $ignorePayment->id : null,
        );

        return $data;
    }
}
