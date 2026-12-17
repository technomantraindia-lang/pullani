<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(): View
    {
        $bookings = Booking::with(['customer', 'package', 'payments'])->orderByDesc('created_at')->get();
        $customers = Customer::orderBy('full_name')->get();
        $packages = Package::orderBy('package_name')->get();

        return view('bookings.index', compact('bookings', 'customers', 'packages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['amount_received'] = 0;

        Booking::create($data);

        return redirect()->to($request->input('_redirect') ?: route('bookings.index'))
            ->with('success', 'Booking saved.');
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $data = $this->validated($request);
        $data['amount_received'] = (float) ($booking->amount_received ?? 0);

        $booking->update($data);

        return redirect()->route('bookings.index')->with('success', 'Booking updated.');
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'booking_status' => ['required', 'in:Enquiry,Confirmed,On Tour,Completed,Cancelled'],
        ]);

        $booking->update(['booking_status' => $data['booking_status']]);

        return redirect()->route('bookings.index')
            ->with('success', 'Booking status updated to '.$data['booking_status'].'.');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return redirect()->route('bookings.index')->with('success', 'Booking deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'booking_reference' => ['nullable', 'string', 'max:255'],
            'booking_date' => ['required', 'date'],
            'tour_type' => ['nullable', 'in:Domestic,International'],
            'travel_start_date' => ['nullable', 'date'],
            'travel_end_date' => ['nullable', 'date'],
            'passenger_count' => ['required', 'integer', 'min:1'],
            'package_description' => ['nullable', 'string'],
            'flight_name' => ['nullable', 'string', 'max:255'],
            'flight_pnr' => ['nullable', 'string', 'max:100'],
            'flight_departure_date' => ['nullable', 'date'],
            'flight_return_date' => ['nullable', 'date'],
            'flight_sector' => ['nullable', 'string', 'max:255'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'booking_status' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['discount'] = (float) ($data['discount'] ?? 0);
        $data['total_amount'] = (float) ($data['total_amount'] ?? 0);
        $data['tour_type'] = ($data['tour_type'] ?? null) ?: 'Domestic';
        $data['booking_status'] = $data['booking_status'] ?: 'Enquiry';
        $data['booking_date'] = $data['booking_date'] ?: now()->toDateString();
        $data['passenger_count'] = (int) ($data['passenger_count'] ?: 1);

        return $data;
    }
}
