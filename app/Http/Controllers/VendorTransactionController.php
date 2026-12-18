<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Vendor;
use App\Models\VendorTransaction;
use App\Support\TransactionReferenceChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorTransactionController extends Controller
{
    public function index(): View
    {
        $transactions = VendorTransaction::with(['vendor.transactions', 'booking.customer', 'booking.package'])
            ->orderByDesc('created_at')
            ->get();
        $vendors = Vendor::orderBy('vendor_name')->get();
        $bookings = Booking::with('customer')->orderByDesc('created_at')->get();

        return view('vendor-transactions.index', compact('transactions', 'vendors', 'bookings'));
    }

    public function paymentsIndex(): View
    {
        $transactions = VendorTransaction::with(['vendor.transactions', 'booking.customer', 'booking.package'])
            ->where('transaction_type', 'Payment to Vendor')
            ->orderByDesc('created_at')
            ->get();
        $vendors = Vendor::orderBy('vendor_name')->get();
        $bookings = Booking::with('customer')->orderByDesc('created_at')->get();

        return view('vendor-payments.index', compact('transactions', 'vendors', 'bookings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        VendorTransaction::create($data);

        return redirect()->to($request->input('_redirect') ?: route('vendor-transactions.index'))
            ->with('success', 'Vendor transaction saved.');
    }

    public function update(Request $request, VendorTransaction $vendorTransaction): RedirectResponse
    {
        $vendorTransaction->update($this->validated($request, $vendorTransaction));

        return redirect()->to($request->input('_redirect') ?: route('vendor-transactions.index'))
            ->with('success', 'Vendor transaction updated.');
    }

    public function destroy(Request $request, VendorTransaction $vendorTransaction): RedirectResponse
    {
        $vendorTransaction->delete();

        return redirect()->to($request->input('_redirect') ?: route('vendor-transactions.index'))
            ->with('success', 'Vendor transaction deleted.');
    }

    private function validated(Request $request, ?VendorTransaction $ignoreTransaction = null): array
    {
        $rules = [
            'vendor_id' => ['required', 'exists:vendors,id'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'transaction_type' => ['required', 'string', 'max:100'],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];

        if ($request->input('transaction_type') === 'Payment to Vendor') {
            $rules['booking_id'] = ['required', 'exists:bookings,id'];
        }

        $data = $request->validate($rules, [
            'booking_id.required' => 'Please select the related booking for this vendor payment',
        ]);

        $data['reference'] = trim((string) ($data['reference'] ?? '')) ?: null;
        TransactionReferenceChecker::assertUnique(
            $data['reference'],
            'reference',
            'vendor_transaction',
            $ignoreTransaction?->id ? (string) $ignoreTransaction->id : null,
        );

        return $data;
    }
}
