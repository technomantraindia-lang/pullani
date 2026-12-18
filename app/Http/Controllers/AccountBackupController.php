<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CrmTaxSetting;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\GstRule;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorTransaction;
use App\Services\AccountingService;
use App\Support\CrmFormat;
use App\Support\SimpleXlsxExporter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AccountBackupController extends Controller
{
    public function __construct(private readonly AccountingService $accounting) {}

    public function downloadExcel(Request $request): Response
    {
        $leads = Lead::orderByDesc('created_at')->get();
        $customers = Customer::with(['bookings', 'payments'])->orderBy('full_name')->get();
        $bookings = Booking::with(['customer', 'package', 'payments'])->orderByDesc('booking_date')->orderByDesc('created_at')->get();
        $payments = Payment::with(['customer', 'booking'])->orderByDesc('payment_date')->orderByDesc('created_at')->get();
        $invoices = Invoice::with(['customer', 'booking.payments'])->orderByDesc('invoice_date')->orderByDesc('created_at')->get();
        $packages = Package::orderBy('package_name')->get();
        $vendors = Vendor::with('transactions')->orderBy('vendor_name')->get();
        $vendorTx = VendorTransaction::with(['vendor', 'booking.customer'])->orderByDesc('transaction_date')->orderByDesc('created_at')->get();
        $vendorPaymentsOnly = $vendorTx->where('transaction_type', 'Payment to Vendor')->values();
        $expenses = Expense::with('booking.customer')->orderByDesc('expense_date')->orderByDesc('created_at')->get();
        $employees = User::orderBy('name')->get();
        $gstRules = GstRule::orderByDesc('is_default')->orderBy('rate')->get();
        $taxSetting = CrmTaxSetting::first();

        $customerLedgerRows = [];
        foreach ($customers as $c) {
            $ledger = $this->accounting->customerLedger((string) $c->id);
            foreach ($ledger['entries'] as $entry) {
                $customerLedgerRows[] = [
                    $c->full_name,
                    $c->phone ?: '',
                    $entry['date'],
                    $entry['entry'],
                    $entry['booking'],
                    $entry['details'],
                    $entry['mode'],
                    $entry['reference'],
                    $entry['notes'],
                    (float) $entry['debit'],
                    (float) $entry['credit'],
                    (float) $entry['running_balance'],
                ];
            }
        }

        $vendorLedgerRows = $this->accounting->vendorLedger(null);
        $allAccountsRows = $this->accounting->allAccountsLedger();
        $customerOutstanding = $this->accounting->customerOutstanding();
        $vendorOutstanding = $this->accounting->vendorOutstanding();
        $incomeExpenseSummary = $this->accounting->incomeExpenseSummary()[0] ?? [
            'customer_receipts' => 0.0,
            'vendor_payments' => 0.0,
            'business_expenses' => 0.0,
            'net_cash_movement' => 0.0,
        ];
        $incomeExpenseDetails = $this->accounting->incomeExpenseDetails();
        $profitLoss = $this->accounting->profitAndLossReport();

        $invoiceItemRows = [];
        foreach ($invoices as $inv) {
            $parsed = CrmFormat::parseInvoiceDescription($inv->description);
            $items = ! empty($parsed['items']) ? $parsed['items'] : [[
                'description' => $inv->description ?: ($inv->booking?->package_description ?: 'Travel services'),
                'qty' => 1,
                'rate' => (float) ($inv->invoice_amount ?? 0),
                'remarks' => '',
            ]];
            foreach ($items as $item) {
                $qty = (float) ($item['qty'] ?? 0);
                $rate = (float) ($item['rate'] ?? 0);
                $amt = isset($item['amount']) ? (float) $item['amount'] : ($qty * $rate);
                $invoiceItemRows[] = [
                    $inv->invoice_number,
                    $inv->invoice_date ?: '',
                    $inv->customer?->full_name ?: '',
                    $inv->booking ? $inv->booking->referenceLabel() : '',
                    (string) ($item['description'] ?? ''),
                    $qty,
                    $rate,
                    $amt,
                    (string) ($item['remarks'] ?? ''),
                ];
            }
        }

        $totalBookingValue = (float) $bookings->sum('final_amount');
        $totalCustomerPaid = (float) $payments->sum('amount');
        $totalCustomerBalance = (float) $bookings->sum('balance_amount');
        $totalVendorPurchases = (float) $vendorTx->where('transaction_type', '!=', 'Payment to Vendor')->sum('amount');
        $totalVendorPayments = (float) $vendorTx->where('transaction_type', 'Payment to Vendor')->sum('amount');
        $totalVendorPayable = max(0.0, $totalVendorPurchases - $totalVendorPayments);
        $totalExpenses = (float) $expenses->sum('amount');

        $exportedAt = now()->timezone('Asia/Kolkata')->format('d M Y, h:i A');
        $exportedBy = $request->user()?->name.' ('.$request->user()?->email.')';

        $dataSheets = [
            [
                'title' => 'Leads',
                'headers' => ['Lead ID', 'Customer Name', 'Phone', 'Email', 'City', 'Destination', 'Travel Date', 'Travellers', 'Trip Type', 'Lead Source', 'Estimated Value', 'Status', 'Priority', 'Next Follow-up', 'Converted At', 'Remarks', 'Follow-up History', 'Created At'],
                'rows' => $leads->map(fn (Lead $l) => [
                    (string) $l->id,
                    $l->customer_name,
                    $l->phone,
                    $l->email ?: '',
                    $l->city ?: '',
                    $l->destination,
                    $l->travel_date ?: '',
                    (int) ($l->passenger_count ?? 0),
                    $l->trip_type ?: '',
                    $l->lead_source ?: '',
                    (float) ($l->estimated_value ?? 0),
                    $l->status ?: '',
                    $l->priority ?: '',
                    $l->next_follow_up ?: '',
                    $l->converted_at ?: '',
                    $l->remarks ?: '',
                    $l->follow_up_history ?: '',
                    $l->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                ])->all(),
            ],
            [
                'title' => 'Customers',
                'headers' => ['Customer ID', 'Full Name', 'Phone', 'Email', 'City', 'Address', 'Bookings Count', 'Total Bookings Value', 'Total Paid', 'Balance Due', 'Notes', 'Created At'],
                'rows' => $customers->map(function (Customer $c) {
                    $bTotal = (float) $c->bookings->sum('final_amount');
                    $pTotal = (float) $c->payments->sum('amount');

                    return [
                        (string) $c->id,
                        $c->full_name,
                        $c->phone ?: '',
                        $c->email ?: '',
                        $c->city ?: '',
                        $c->address ?: '',
                        $c->bookings->count(),
                        $bTotal,
                        $pTotal,
                        max(0.0, $bTotal - $pTotal),
                        $c->notes ?: '',
                        $c->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                    ];
                })->all(),
            ],
            [
                'title' => 'Bookings',
                'headers' => ['Booking ID', 'Booking Ref', 'Customer', 'Customer Phone', 'Package', 'Tour Type', 'Booking Date', 'Travel Start', 'Travel End', 'Passengers', 'Status', 'Package Details', 'Flight Name', 'PNR', 'Flight Departure', 'Flight Return', 'Flight Route', 'Total Amount', 'Discount', 'Final Amount', 'Amount Received', 'Balance Amount', 'Notes', 'Created At'],
                'rows' => $bookings->map(fn (Booking $b) => [
                    (string) $b->id,
                    $b->referenceLabel(),
                    $b->customer?->full_name ?: '',
                    $b->customer?->phone ?: '',
                    $b->package?->package_name ?: '',
                    $b->tour_type ?: 'Domestic',
                    $b->booking_date ?: '',
                    $b->travel_start_date ?: '',
                    $b->travel_end_date ?: '',
                    (int) ($b->passenger_count ?? 1),
                    $b->booking_status ?: '',
                    $b->package_description ?: '',
                    $b->flight_name ?: '',
                    $b->flight_pnr ?: '',
                    $b->flight_departure_date ?: '',
                    $b->flight_return_date ?: '',
                    $b->flight_sector ?: '',
                    (float) ($b->total_amount ?? 0),
                    (float) ($b->discount ?? 0),
                    (float) ($b->final_amount ?? 0),
                    (float) ($b->amount_received ?? 0),
                    (float) ($b->balance_amount ?? 0),
                    $b->notes ?: '',
                    $b->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                ])->all(),
            ],
            [
                'title' => 'Payments',
                'headers' => ['Payment ID', 'Payment Date', 'Booking Ref', 'Customer', 'Phone', 'Amount', 'Payment Mode', 'Transaction Reference', 'Notes', 'Created At'],
                'rows' => $payments->map(fn (Payment $p) => [
                    (string) $p->id,
                    $p->payment_date ?: '',
                    $p->booking ? $p->booking->referenceLabel() : '',
                    $p->customer?->full_name ?: '',
                    $p->customer?->phone ?: '',
                    (float) ($p->amount ?? 0),
                    $p->payment_method ?: '',
                    $p->transaction_reference ?: '',
                    $p->notes ?: '',
                    $p->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                ])->all(),
            ],
            [
                'title' => 'Invoices',
                'headers' => ['Invoice ID', 'Invoice Number', 'Invoice Date', 'Due Date', 'Booking Ref', 'Customer', 'Line Items Summary', 'Subtotal', 'Discount', 'Invoice Amount (Base)', 'GST Rule', 'GST Rate (%)', 'GST Amount', 'Total Invoice Amount', 'Booking Paid', 'Balance Due', 'Additional Notes'],
                'rows' => $invoices->map(function (Invoice $inv) {
                    $parsed = CrmFormat::parseInvoiceDescription($inv->description);
                    $tax = CrmFormat::invoiceTaxBreakdown($inv);
                    $meta = CrmFormat::parseInvoiceNotes($inv->notes);
                    $paid = $inv->booking ? (float) $inv->booking->payments->sum('amount') : 0.0;
                    $itemSummary = collect($parsed['items'] ?? [])
                        ->map(fn ($it) => trim(($it['description'] ?? '').' x'.($it['qty'] ?? 1)))
                        ->filter()
                        ->implode(' | ');
                    if ($itemSummary === '') {
                        $itemSummary = (string) ($inv->description ?: ($inv->booking?->package_description ?: ''));
                    }

                    return [
                        (string) $inv->id,
                        $inv->invoice_number,
                        $inv->invoice_date ?: '',
                        $inv->due_date ?: '',
                        $inv->booking ? $inv->booking->referenceLabel() : '',
                        $inv->customer?->full_name ?: '',
                        $itemSummary,
                        (float) ($parsed['subtotal'] ?? $tax['base_amount']),
                        (float) ($tax['discount'] ?? 0),
                        (float) $tax['base_amount'],
                        (string) ($tax['gst_rule_name'] ?: ''),
                        (float) $tax['gst_rate'],
                        (float) $tax['gst_amount'],
                        (float) $tax['total_amount'],
                        $paid,
                        max(0.0, (float) $tax['total_amount'] - $paid),
                        (string) ($meta['additional_notes'] ?? ($meta['legacy_notes'] ?? '')),
                    ];
                })->all(),
            ],
            [
                'title' => 'Invoice Items',
                'headers' => ['Invoice Number', 'Invoice Date', 'Customer', 'Booking Ref', 'Item / Service Description', 'Qty', 'Rate', 'Amount', 'Remarks'],
                'rows' => $invoiceItemRows,
            ],
            [
                'title' => 'Packages',
                'headers' => ['Package ID', 'Package Name', 'Destination', 'Duration', 'Selling Price', 'Active', 'Description', 'Created At'],
                'rows' => $packages->map(fn (Package $pkg) => [
                    (string) $pkg->id,
                    $pkg->package_name,
                    $pkg->destination ?: '',
                    $pkg->duration ?: '',
                    (float) ($pkg->selling_price ?? 0),
                    $pkg->active ? 'Yes' : 'No',
                    $pkg->description ?: '',
                    $pkg->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                ])->all(),
            ],
            [
                'title' => 'Vendors',
                'headers' => ['Vendor ID', 'Vendor Name', 'Contact Person', 'Phone', 'Email', 'City', 'Address', 'Total Purchases', 'Total Payments', 'Payable Balance', 'Notes', 'Created At'],
                'rows' => $vendors->map(function (Vendor $v) {
                    $credit = (float) $v->transactions->where('transaction_type', '!=', 'Payment to Vendor')->sum('amount');
                    $debit = (float) $v->transactions->where('transaction_type', 'Payment to Vendor')->sum('amount');

                    return [
                        (string) $v->id,
                        $v->vendor_name,
                        $v->contact_person ?: '',
                        $v->phone ?: '',
                        $v->email ?: '',
                        $v->city ?: '',
                        $v->address ?: '',
                        $credit,
                        $debit,
                        $credit - $debit,
                        $v->notes ?: '',
                        $v->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                    ];
                })->all(),
            ],
            [
                'title' => 'Vendor Transactions',
                'headers' => ['Transaction ID', 'Date', 'Vendor', 'Booking Ref', 'Customer', 'Transaction Type', 'Amount', 'Payment Mode', 'Reference', 'Description', 'Created At'],
                'rows' => $vendorTx->map(fn (VendorTransaction $vt) => [
                    (string) $vt->id,
                    $vt->transaction_date ?: '',
                    $vt->vendor?->vendor_name ?: '',
                    $vt->booking ? $vt->booking->referenceLabel() : '',
                    $vt->booking?->customer?->full_name ?: '',
                    $vt->transaction_type,
                    (float) ($vt->amount ?? 0),
                    $vt->payment_method ?: '',
                    $vt->reference ?: '',
                    $vt->description ?: '',
                    $vt->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                ])->all(),
            ],
            [
                'title' => 'Vendor Payments',
                'headers' => ['Date', 'Vendor', 'Booking Ref', 'Customer', 'Amount Paid', 'Payment Mode', 'Reference', 'Description'],
                'rows' => $vendorPaymentsOnly->map(fn (VendorTransaction $vt) => [
                    $vt->transaction_date ?: '',
                    $vt->vendor?->vendor_name ?: '',
                    $vt->booking ? $vt->booking->referenceLabel() : '',
                    $vt->booking?->customer?->full_name ?: '',
                    (float) ($vt->amount ?? 0),
                    $vt->payment_method ?: '',
                    $vt->reference ?: '',
                    $vt->description ?: '',
                ])->all(),
            ],
            [
                'title' => 'Expenses',
                'headers' => ['Expense ID', 'Expense Date', 'Booking Ref', 'Customer', 'Category', 'Description', 'Amount', 'Payment Mode', 'Reference', 'Notes', 'Created At'],
                'rows' => $expenses->map(fn (Expense $e) => [
                    (string) $e->id,
                    $e->expense_date ?: '',
                    $e->booking ? $e->booking->referenceLabel() : 'General / Overhead',
                    $e->booking?->customer?->full_name ?: '',
                    $e->category,
                    $e->description,
                    (float) ($e->amount ?? 0),
                    $e->payment_method ?: '',
                    $e->reference ?: '',
                    $e->notes ?: '',
                    $e->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                ])->all(),
            ],
            [
                'title' => 'Customer Ledger',
                'headers' => ['Customer Name', 'Phone', 'Date', 'Entry', 'Booking Ref', 'Package / Details', 'Mode', 'Transaction Ref', 'Notes', 'Debit', 'Credit', 'Running Balance'],
                'rows' => $customerLedgerRows,
            ],
            [
                'title' => 'Vendor Ledger',
                'headers' => ['Vendor Name', 'Date', 'Transaction Type', 'Reference', 'Description', 'Debit (Paid)', 'Credit (Purchase)', 'Payable Balance'],
                'rows' => array_map(fn (array $r) => [
                    $r['vendor_name'],
                    $r['transaction_date'],
                    $r['transaction_type'],
                    $r['reference'],
                    $r['description'],
                    (float) $r['debit'],
                    (float) $r['credit'],
                    (float) $r['balance_payable'],
                ], $vendorLedgerRows),
            ],
            [
                'title' => 'All Accounts Ledger',
                'headers' => ['Account Type', 'Account Name', 'Date', 'Transaction Type', 'Reference', 'Description', 'Debit', 'Credit'],
                'rows' => array_map(fn (array $r) => [
                    $r['account_type'],
                    $r['account_name'],
                    $r['transaction_date'],
                    $r['transaction_type'],
                    $r['reference'],
                    $r['description'],
                    (float) $r['debit'],
                    (float) $r['credit'],
                ], $allAccountsRows),
            ],
            [
                'title' => 'Customer Outstanding',
                'headers' => ['Customer Name', 'Phone', 'Email', 'Bookings Value', 'Payments Received', 'Outstanding Balance', 'Status'],
                'rows' => array_map(fn (array $r) => [
                    $r['customer_name'],
                    $r['phone'],
                    $r['email'] ?? '',
                    (float) $r['total_bookings'],
                    (float) $r['total_payments'],
                    (float) $r['outstanding_balance'],
                    $r['account_status'],
                ], $customerOutstanding),
            ],
            [
                'title' => 'Vendor Outstanding',
                'headers' => ['Vendor Name', 'Phone', 'Total Purchases', 'Total Payments', 'Payable Balance'],
                'rows' => array_map(fn (array $r) => [
                    $r['vendor_name'],
                    $r['phone'],
                    (float) $r['total_purchases'],
                    (float) $r['total_payments'],
                    (float) $r['outstanding_balance'],
                ], $vendorOutstanding),
            ],
            [
                'title' => 'Income & Expenses',
                'headers' => ['Date', 'Type', 'Party / Category', 'Details', 'Mode', 'Reference', 'Flow', 'Amount'],
                'rows' => array_map(fn (array $m) => [
                    $m['date'],
                    $m['kind_label'],
                    $m['party'],
                    $m['details'],
                    $m['mode'],
                    $m['reference'],
                    $m['sign'] === '+' ? 'Inflow (+)' : 'Outflow (-)',
                    (float) $m['amount'],
                ], $incomeExpenseDetails['movements'] ?? []),
            ],
            [
                'title' => 'Expense Categories',
                'headers' => ['Expense Category', 'Number of Entries', 'Total Amount'],
                'rows' => array_map(fn (array $c) => [
                    $c['category'],
                    (int) $c['count'],
                    (float) $c['total'],
                ], $incomeExpenseDetails['expenseByCategory'] ?? []),
            ],
            [
                'title' => 'Profit & Loss (Booking)',
                'headers' => ['Booking Ref', 'Booking Date', 'Customer', 'Package / Tour', 'Status', 'Booking Amount', 'Vendor Purchase', 'Booking Expense', 'Profit / Loss', 'Margin (%)'],
                'rows' => array_map(fn (array $r) => [
                    $r['booking_ref'],
                    $r['booking_date'],
                    $r['customer_name'],
                    $r['package_name'],
                    $r['booking_status'],
                    (float) $r['booking_amount'],
                    (float) $r['vendor_purchase'],
                    (float) $r['booking_expense'],
                    (float) $r['profit'],
                    (float) $r['margin_pct'],
                ], $profitLoss['bookingRows'] ?? []),
            ],
            [
                'title' => 'Profit & Loss (Customer)',
                'headers' => ['Customer Name', 'Phone', 'Bookings Count', 'Booking Amount', 'Vendor Purchase', 'Booking Expense', 'Profit / Loss', 'Margin (%)'],
                'rows' => array_map(fn (array $r) => [
                    $r['customer_name'],
                    $r['phone'],
                    (int) $r['bookings_count'],
                    (float) $r['booking_amount'],
                    (float) $r['vendor_purchase'],
                    (float) $r['booking_expense'],
                    (float) $r['profit'],
                    (float) $r['margin_pct'],
                ], $profitLoss['customerRows'] ?? []),
            ],
            [
                'title' => 'User Accounts',
                'headers' => ['User ID', 'Name', 'Login ID (Email)', 'Role', 'Phone', 'Designation', 'Created At'],
                'rows' => $employees->map(fn (User $u) => [
                    (int) $u->id,
                    $u->name,
                    $u->email,
                    ucfirst((string) ($u->role ?: 'admin')),
                    $u->phone ?: '',
                    $u->designation ?: '',
                    $u->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i') ?: '',
                ])->all(),
            ],
            [
                'title' => 'GST & Tax Settings',
                'headers' => ['Setting / Rule Name', 'Rate (%)', 'HSN / SAC', 'Default', 'Active / Details'],
                'rows' => array_merge(
                    [[
                        'Seller GST Configuration',
                        0.0,
                        $taxSetting?->seller_gstin ?: 'Not configured',
                        $taxSetting?->gst_enabled ? 'GST Enabled' : 'GST Disabled',
                        ($taxSetting?->seller_state ?: 'Maharashtra').' ('.($taxSetting?->seller_state_code ?: '27').')',
                    ]],
                    $gstRules->map(fn (GstRule $rule) => [
                        $rule->name,
                        (float) $rule->rate,
                        $rule->hsn_sac ?: '',
                        $rule->is_default ? 'Yes' : 'No',
                        $rule->is_active ? 'Active' : 'Inactive',
                    ])->all()
                ),
            ],
        ];

        $summaryRows = [
            ['Company', 'PULLANI HOLIDAYS (CRM 7)', 'ISO 9001:2015 Certified Company · Estd. 2018'],
            ['Backup Generated At', $exportedAt, 'IST (Asia/Kolkata)'],
            ['Exported By', $exportedBy, 'Complete '.(count($dataSheets) + 1).'-Sheet Account Backup'],
            ['Total Booking Value (INR)', $totalBookingValue, 'Final booking amount across all bookings'],
            ['Payments Received (INR)', $totalCustomerPaid, 'Total customer receipts'],
            ['Customer Outstanding (INR)', $totalCustomerBalance, 'Total receivable balance'],
            ['Vendor Purchases (INR)', $totalVendorPurchases, 'Total supplier payable billed'],
            ['Vendor Payments (INR)', $totalVendorPayments, 'Total paid to suppliers'],
            ['Vendor Payable Balance (INR)', $totalVendorPayable, 'Remaining supplier payable'],
            ['Business Expenses (INR)', $totalExpenses, 'Total overhead & booking expenses'],
            ['Booking Profit (INR)', (float) ($profitLoss['summary']['booking_profit'] ?? 0), 'Booking Amount - Vendor Purchase - Booking Expense'],
            ['Overall Net Profit (INR)', (float) ($profitLoss['summary']['overall_net_profit'] ?? 0), 'Booking Profit minus unallocated vendor/general expenses'],
            ['Net Cash Movement (INR)', (float) $incomeExpenseSummary['net_cash_movement'], 'Customer receipts - Vendor payouts - Business expenses'],
            ['--- INCLUDED EXCEL TABS ---', count($dataSheets) + 1, 'Check the tabs at the bottom of Excel to view each module'],
        ];

        foreach ($dataSheets as $idx => $ds) {
            $summaryRows[] = [
                'Tab '.($idx + 2).': '.$ds['title'],
                count($ds['rows']),
                'Records exported in sheet "'.$ds['title'].'"',
            ];
        }

        $sheets = array_merge([[
            'title' => 'Account Summary',
            'headers' => ['Section / Metric', 'Value / Rows', 'Details'],
            'rows' => $summaryRows,
        ]], $dataSheets);

        $xlsx = SimpleXlsxExporter::build($sheets);
        $stamp = now()->timezone('Asia/Kolkata')->format('Y-m-d_Hi');
        $filename = "Pullani_Holidays_Full_Account_Backup_{$stamp}.xlsx";

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
