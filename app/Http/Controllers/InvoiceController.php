<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Invoice;
use App\Support\CrmFormat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = Invoice::with(['booking', 'customer'])->orderByDesc('created_at')->get();
        $bookings = Booking::with('customer')->orderByDesc('created_at')->get();

        return view('invoices.index', compact('invoices', 'bookings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->buildInvoicePayload($request);
        if (isset($payload['error'])) {
            return back()->withInput()->with('error', $payload['error']);
        }

        $payload['created_by'] = $request->user()->id;
        Invoice::create($payload);

        return redirect()->to($request->input('_redirect') ?: route('invoices.index'))
            ->with('success', 'Invoice saved.');
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $payload = $this->buildInvoicePayload($request);
        if (isset($payload['error'])) {
            return back()->withInput()->with('error', $payload['error']);
        }

        $invoice->update($payload);

        return redirect()->route('invoices.index')->with('success', 'Invoice updated.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'Invoice deleted.');
    }

    public function print(Invoice $invoice): View
    {
        return view('invoices.print', $this->invoiceViewData($invoice));
    }

    public function pdf(Invoice $invoice): Response
    {
        $data = $this->invoiceViewData($invoice);
        $safeNumber = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $invoice->invoice_number);

        return Pdf::loadView('invoices.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download("Pullani_Holidays_Invoice_{$safeNumber}.pdf");
    }

    private function invoiceViewData(Invoice $invoice): array
    {
        $invoice->load(['booking.payments', 'customer']);
        $booking = $invoice->booking;
        $customer = $invoice->customer;

        $parsed = CrmFormat::parseInvoiceDescription($invoice->description);
        $meta = CrmFormat::parseInvoiceNotes($invoice->notes);

        $items = ! empty($parsed['items'])
            ? $parsed['items']
            : [[
                'description' => $invoice->description ?: ($booking?->package_description ?: 'Travel services'),
                'qty' => 1,
                'rate' => (float) ($invoice->invoice_amount ?? 0),
                'remarks' => '',
            ]];

        $subtotal = array_reduce($items, function (float $sum, array $x): float {
            $amt = $x['amount'] ?? ((float) ($x['qty'] ?? 0) * (float) ($x['rate'] ?? 0));

            return $sum + (float) $amt;
        }, 0.0);

        $discount = (float) ($meta['discount'] ?? $parsed['discount'] ?? 0);
        $grand = max(0, (float) ($invoice->invoice_amount ?? ($subtotal - $discount)));
        $bookingPaid = $booking ? (float) $booking->payments->sum('amount') : 0.0;

        return compact(
            'invoice',
            'booking',
            'customer',
            'items',
            'subtotal',
            'discount',
            'grand',
            'meta',
            'bookingPaid',
        );
    }

    private function buildInvoicePayload(Request $request): array
    {
        $validated = $request->validate([
            'invoice_number' => ['required', 'string', 'max:255'],
            'booking_id' => ['required', 'exists:bookings,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
        ]);

        $rawItems = $request->input('items', []);
        $items = [];
        for ($i = 0; $i < 6; $i++) {
            $row = $rawItems[$i] ?? [];
            $description = trim((string) ($row['description'] ?? ''));
            $qty = (float) ($row['qty'] ?? 0);
            $rate = (float) ($row['rate'] ?? 0);
            $remarks = trim((string) ($row['remarks'] ?? ''));

            if ($description !== '' || $qty > 0 || $rate > 0 || $remarks !== '') {
                $items[] = [
                    'description' => $description,
                    'qty' => $qty,
                    'rate' => $rate,
                    'remarks' => $remarks,
                    'amount' => $qty * $rate,
                ];
            }
        }

        if (empty($items)) {
            return ['error' => 'Enter at least one service line'];
        }

        $subtotal = array_reduce($items, fn (float $s, array $x) => $s + (float) $x['amount'], 0.0);
        $discount = (float) ($request->input('discount') ?? 0);

        if ($discount > $subtotal) {
            return ['error' => 'Discount cannot exceed subtotal'];
        }

        $booking = Booking::findOrFail($validated['booking_id']);

        return [
            'invoice_number' => $validated['invoice_number'],
            'booking_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'invoice_date' => $validated['invoice_date'],
            'due_date' => $validated['due_date'] ?: null,
            'description' => 'PHINV1:'.json_encode([
                'items' => $items,
                'subtotal' => $subtotal,
                'discount' => $discount,
            ]),
            'notes' => 'PHMETA1:'.json_encode([
                'discount' => $discount,
                'payment_mode' => trim((string) $request->input('payment_mode', '')),
                'transaction_reference' => trim((string) $request->input('transaction_reference', '')),
                'additional_notes' => trim((string) $request->input('additional_notes', '')),
            ]),
            'invoice_amount' => max(0, $subtotal - $discount),
        ];
    }
}
