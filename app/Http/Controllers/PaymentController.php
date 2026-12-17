<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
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

    public function update(Request $request, Payment $payment): RedirectResponse
    {
        $oldBooking = $payment->booking;
        $data = $this->validated($request);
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

    private function validated(Request $request): array
    {
        return $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
