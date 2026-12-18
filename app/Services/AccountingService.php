<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Vendor;
use App\Models\VendorTransaction;

class AccountingService
{
    public function customerLedger(string $customerId): array
    {
        $customer = Customer::find($customerId);
        if (! $customer) {
            return ['customer' => null, 'entries' => [], 'totalCharges' => 0.0, 'totalPaid' => 0.0, 'balance' => 0.0];
        }

        $entries = [];
        $bookings = Booking::with('package')->where('customer_id', $customer->id)->get();
        foreach ($bookings as $b) {
            $entries[] = [
                'date' => $b->booking_date ?: $b->created_at?->toDateString() ?: '',
                'entry' => 'Booking charge',
                'booking' => $b->referenceLabel(),
                'details' => $b->package_description ?: $b->package?->package_name ?: 'Travel booking',
                'mode' => '—',
                'reference' => '—',
                'notes' => $b->notes ?: '',
                'debit' => (float) ($b->final_amount ?? max(0, (float) $b->total_amount - (float) $b->discount)),
                'credit' => 0.0,
            ];
        }

        $bookingIds = $bookings->pluck('id');
        $payments = Payment::with('booking.package')
            ->where('customer_id', $customer->id)
            ->orWhereIn('booking_id', $bookingIds)
            ->get();

        foreach ($payments as $p) {
            $b = $p->booking;
            $entries[] = [
                'date' => $p->payment_date ?: $p->created_at?->toDateString() ?: '',
                'entry' => 'Payment received',
                'booking' => $b ? $b->referenceLabel() : '—',
                'details' => $b?->package_description ?: $b?->package?->package_name ?: 'Payment',
                'mode' => $p->payment_method ?: '—',
                'reference' => $p->transaction_reference ?: '—',
                'notes' => $p->notes ?: '',
                'debit' => 0.0,
                'credit' => (float) $p->amount,
            ];
        }

        usort($entries, function (array $a, array $b): int {
            $cmp = strcmp($a['date'], $b['date']);
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a['entry'] === 'Booking charge' ? -1 : 1;
        });

        $running = 0.0;
        $totalCharges = 0.0;
        $totalPaid = 0.0;

        foreach ($entries as &$entry) {
            $totalCharges += $entry['debit'];
            $totalPaid += $entry['credit'];
            $running += $entry['debit'] - $entry['credit'];
            $entry['running_balance'] = $running;
        }
        unset($entry);

        return [
            'customer' => $customer,
            'entries' => $entries,
            'totalCharges' => $totalCharges,
            'totalPaid' => $totalPaid,
            'balance' => $totalCharges - $totalPaid,
        ];
    }

    public function vendorLedger(?string $vendorId = null): array
    {
        $query = VendorTransaction::with('vendor')
            ->orderBy('transaction_date')
            ->orderBy('created_at');

        if ($vendorId) {
            $query->where('vendor_id', $vendorId);
        }

        $transactions = $query->get();
        $balances = [];
        $rows = [];

        foreach ($transactions as $tx) {
            $isPayment = $tx->transaction_type === 'Payment to Vendor';
            $debit = $isPayment ? (float) $tx->amount : 0.0;
            $credit = $isPayment ? 0.0 : (float) $tx->amount;

            $vid = (string) $tx->vendor_id;
            $balances[$vid] = ($balances[$vid] ?? 0.0) + $credit - $debit;

            $rows[] = [
                'vendor_id' => $vid,
                'vendor_name' => $tx->vendor?->vendor_name ?: 'Unknown vendor',
                'transaction_date' => $tx->transaction_date,
                'transaction_type' => $tx->transaction_type,
                'reference' => $tx->reference ?: '—',
                'description' => $tx->description ?: '—',
                'debit' => $debit,
                'credit' => $credit,
                'balance_payable' => $balances[$vid],
            ];
        }

        return $rows;
    }

    public function allAccountsLedger(): array
    {
        $rows = [];

        foreach (Booking::with('customer')->get() as $b) {
            $rows[] = [
                'account_type' => 'Customer',
                'account_name' => $b->customer?->full_name ?: 'Unknown customer',
                'transaction_date' => $b->booking_date,
                'transaction_type' => 'Booking Charge',
                'reference' => $b->referenceLabel(),
                'description' => $b->package_description ?: 'Travel booking',
                'debit' => (float) $b->final_amount,
                'credit' => 0.0,
            ];
        }

        foreach (Payment::with(['customer', 'booking'])->get() as $p) {
            $rows[] = [
                'account_type' => 'Customer',
                'account_name' => $p->customer?->full_name ?: 'Unknown customer',
                'transaction_date' => $p->payment_date,
                'transaction_type' => 'Payment Received',
                'reference' => $p->transaction_reference ?: ($p->booking ? $p->booking->referenceLabel() : '—'),
                'description' => $p->notes ?: ($p->payment_method ?: 'Customer payment'),
                'debit' => 0.0,
                'credit' => (float) $p->amount,
            ];
        }

        foreach (VendorTransaction::with('vendor')->get() as $vt) {
            $isPayment = $vt->transaction_type === 'Payment to Vendor';
            $rows[] = [
                'account_type' => 'Vendor',
                'account_name' => $vt->vendor?->vendor_name ?: 'Unknown vendor',
                'transaction_date' => $vt->transaction_date,
                'transaction_type' => $vt->transaction_type,
                'reference' => $vt->reference ?: '—',
                'description' => $vt->description ?: '—',
                'debit' => $isPayment ? (float) $vt->amount : 0.0,
                'credit' => $isPayment ? 0.0 : (float) $vt->amount,
            ];
        }

        foreach (Expense::all() as $e) {
            $rows[] = [
                'account_type' => 'Expense',
                'account_name' => $e->category,
                'transaction_date' => $e->expense_date,
                'transaction_type' => 'Business Expense',
                'reference' => $e->reference ?: '—',
                'description' => $e->description,
                'debit' => (float) $e->amount,
                'credit' => 0.0,
            ];
        }

        usort($rows, fn (array $a, array $b): int => strcmp((string) $b['transaction_date'], (string) $a['transaction_date']));

        return $rows;
    }

    public function customerOutstanding(): array
    {
        return Customer::with(['bookings', 'payments'])
            ->orderBy('full_name')
            ->get()
            ->map(function (Customer $c): array {
                $totalBookings = (float) $c->bookings->sum('final_amount');
                $totalPayments = (float) $c->payments->sum('amount');
                $outstanding = $totalBookings - $totalPayments;

                return [
                    'customer_id' => $c->id,
                    'customer_name' => $c->full_name,
                    'phone' => $c->phone ?: '—',
                    'email' => $c->email ?: '—',
                    'total_bookings' => $totalBookings,
                    'total_payments' => $totalPayments,
                    'outstanding_balance' => $outstanding,
                    'account_status' => $outstanding > 0 ? 'Due' : ($outstanding < 0 ? 'Advance' : 'Settled'),
                ];
            })
            ->values()
            ->all();
    }

    public function vendorOutstanding(): array
    {
        return Vendor::with('transactions')
            ->orderBy('vendor_name')
            ->get()
            ->map(function (Vendor $v): array {
                $purchases = (float) $v->transactions
                    ->where('transaction_type', '!=', 'Payment to Vendor')
                    ->sum('amount');
                $payments = (float) $v->transactions
                    ->where('transaction_type', 'Payment to Vendor')
                    ->sum('amount');

                return [
                    'vendor_name' => $v->vendor_name,
                    'phone' => $v->phone ?: '—',
                    'total_purchases' => $purchases,
                    'total_payments' => $payments,
                    'outstanding_balance' => $purchases - $payments,
                ];
            })
            ->values()
            ->all();
    }

    public function incomeExpenseSummary(): array
    {
        $customerReceipts = (float) Payment::sum('amount');
        $vendorPayments = (float) VendorTransaction::where('transaction_type', 'Payment to Vendor')->sum('amount');
        $businessExpenses = (float) Expense::sum('amount');

        return [[
            'customer_receipts' => $customerReceipts,
            'vendor_payments' => $vendorPayments,
            'business_expenses' => $businessExpenses,
            'net_cash_movement' => $customerReceipts - $vendorPayments - $businessExpenses,
        ]];
    }

    public function incomeExpenseDetails(): array
    {
        $payments = Payment::with(['customer', 'booking'])->get();
        $vendorPayments = VendorTransaction::with('vendor')
            ->where('transaction_type', 'Payment to Vendor')
            ->get();
        $expenses = Expense::all();

        $customerReceiptsTotal = (float) $payments->sum('amount');
        $vendorPaymentsTotal = (float) $vendorPayments->sum('amount');
        $businessExpensesTotal = (float) $expenses->sum('amount');

        $movements = [];

        foreach ($payments as $p) {
            $movements[] = [
                'date' => $p->payment_date ?: $p->created_at?->toDateString() ?: '',
                'kind' => 'receipt',
                'kind_label' => 'Customer Receipt',
                'party' => $p->customer?->full_name ?: 'Unknown customer',
                'details' => $p->booking ? ($p->booking->package_description ?: $p->booking->referenceLabel()) : ($p->notes ?: 'Booking payment'),
                'mode' => $p->payment_method ?: '—',
                'reference' => $p->transaction_reference ?: ($p->booking ? $p->booking->referenceLabel() : '—'),
                'amount' => (float) $p->amount,
                'sign' => '+',
            ];
        }

        foreach ($vendorPayments as $vt) {
            $movements[] = [
                'date' => $vt->transaction_date ?: $vt->created_at?->toDateString() ?: '',
                'kind' => 'vendor_payment',
                'kind_label' => 'Vendor Payout',
                'party' => $vt->vendor?->vendor_name ?: 'Unknown vendor',
                'details' => $vt->description ?: 'Supplier payment',
                'mode' => $vt->payment_method ?: '—',
                'reference' => $vt->reference ?: '—',
                'amount' => (float) $vt->amount,
                'sign' => '-',
            ];
        }

        foreach ($expenses as $e) {
            $movements[] = [
                'date' => $e->expense_date ?: $e->created_at?->toDateString() ?: '',
                'kind' => 'expense',
                'kind_label' => 'Business Expense',
                'party' => $e->category ?: 'General',
                'details' => $e->description ?: '—',
                'mode' => $e->payment_method ?: '—',
                'reference' => $e->reference ?: '—',
                'amount' => (float) $e->amount,
                'sign' => '-',
            ];
        }

        usort($movements, fn (array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date']));

        $expenseByCategory = $expenses
            ->groupBy(fn (Expense $e): string => $e->category ?: 'General')
            ->map(fn ($group, string $category): array => [
                'category' => $category,
                'count' => $group->count(),
                'total' => (float) $group->sum('amount'),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'summary' => [
                'customer_receipts' => $customerReceiptsTotal,
                'vendor_payments' => $vendorPaymentsTotal,
                'business_expenses' => $businessExpensesTotal,
                'net_cash_movement' => $customerReceiptsTotal - $vendorPaymentsTotal - $businessExpensesTotal,
            ],
            'counts' => [
                'receipt' => $payments->count(),
                'vendor_payment' => $vendorPayments->count(),
                'expense' => $expenses->count(),
            ],
            'expenseByCategory' => $expenseByCategory,
            'movements' => $movements,
        ];
    }

    /**
     * Build Booking-ID-wise and Customer-wise Profit & Loss report:
     * Profit = Booking Amount - Vendor Purchase - Booking Expense.
     *
     * @return array<string, mixed>
     */
    public function profitAndLossReport(): array
    {
        $bookings = Booking::with(['customer', 'package', 'vendorTransactions', 'expenses'])
            ->orderByDesc('booking_date')
            ->orderByDesc('created_at')
            ->get();

        $bookingRows = [];
        $customerMap = [];

        foreach ($bookings as $b) {
            $bookingAmount = (float) ($b->final_amount ?? max(0.0, (float) $b->total_amount - (float) $b->discount));
            $vendorPurchase = (float) $b->vendorTransactions
                ->where('transaction_type', '!=', 'Payment to Vendor')
                ->sum('amount');
            $bookingExpense = (float) $b->expenses->sum('amount');
            $profit = $bookingAmount - $vendorPurchase - $bookingExpense;
            $marginPct = $bookingAmount > 0 ? round(($profit / $bookingAmount) * 100, 1) : 0.0;

            $cid = (string) ($b->customer_id ?: 'unknown');
            $customerName = $b->customer?->full_name ?: 'Unknown customer';
            $customerPhone = $b->customer?->phone ?: '—';

            $bookingRows[] = [
                'booking_id' => (string) $b->id,
                'booking_ref' => $b->referenceLabel(),
                'booking_date' => $b->booking_date ?: $b->created_at?->toDateString() ?: '',
                'customer_id' => $cid,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'package_name' => $b->package_description ?: ($b->package?->package_name ?: 'Travel package'),
                'tour_type' => $b->tour_type ?: 'Domestic',
                'booking_status' => $b->booking_status ?: 'Enquiry',
                'booking_amount' => $bookingAmount,
                'vendor_purchase' => $vendorPurchase,
                'booking_expense' => $bookingExpense,
                'profit' => $profit,
                'margin_pct' => $marginPct,
            ];

            if (! isset($customerMap[$cid])) {
                $customerMap[$cid] = [
                    'customer_id' => $cid,
                    'customer_name' => $customerName,
                    'phone' => $customerPhone,
                    'bookings_count' => 0,
                    'booking_amount' => 0.0,
                    'vendor_purchase' => 0.0,
                    'booking_expense' => 0.0,
                    'profit' => 0.0,
                    'margin_pct' => 0.0,
                ];
            }

            $customerMap[$cid]['bookings_count']++;
            $customerMap[$cid]['booking_amount'] += $bookingAmount;
            $customerMap[$cid]['vendor_purchase'] += $vendorPurchase;
            $customerMap[$cid]['booking_expense'] += $bookingExpense;
            $customerMap[$cid]['profit'] += $profit;
        }

        $customerRows = array_values(array_map(function (array $row): array {
            $row['margin_pct'] = $row['booking_amount'] > 0
                ? round(($row['profit'] / $row['booking_amount']) * 100, 1)
                : 0.0;

            return $row;
        }, $customerMap));

        usort($customerRows, fn (array $a, array $b): int => $b['profit'] <=> $a['profit']);

        $totalBookingAmount = array_reduce($bookingRows, fn (float $n, array $r) => $n + $r['booking_amount'], 0.0);
        $totalVendorPurchase = array_reduce($bookingRows, fn (float $n, array $r) => $n + $r['vendor_purchase'], 0.0);
        $totalBookingExpense = array_reduce($bookingRows, fn (float $n, array $r) => $n + $r['booking_expense'], 0.0);
        $bookingProfit = $totalBookingAmount - $totalVendorPurchase - $totalBookingExpense;

        $unallocatedVendorPurchases = (float) VendorTransaction::whereNull('booking_id')
            ->where('transaction_type', '!=', 'Payment to Vendor')
            ->sum('amount');
        $unallocatedExpenses = (float) Expense::whereNull('booking_id')->sum('amount');
        $overallNetProfit = $bookingProfit - $unallocatedVendorPurchases - $unallocatedExpenses;

        return [
            'bookingRows' => $bookingRows,
            'customerRows' => $customerRows,
            'summary' => [
                'bookings_count' => count($bookingRows),
                'customers_count' => count($customerRows),
                'total_booking_amount' => $totalBookingAmount,
                'total_vendor_purchase' => $totalVendorPurchase,
                'total_booking_expense' => $totalBookingExpense,
                'booking_profit' => $bookingProfit,
                'unallocated_vendor_purchases' => $unallocatedVendorPurchases,
                'unallocated_expenses' => $unallocatedExpenses,
                'overall_net_profit' => $overallNetProfit,
                'margin_pct' => $totalBookingAmount > 0 ? round(($bookingProfit / $totalBookingAmount) * 100, 1) : 0.0,
            ],
        ];
    }
}
