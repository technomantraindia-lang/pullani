<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Vendor;
use App\Services\AccountingService;
use App\Support\CrmFormat;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function __construct(private readonly AccountingService $accounting) {}

    public function customerLedger(Request $request): View
    {
        $customers = Customer::orderBy('full_name')->get();
        $selectedId = (string) $request->query('customer', '');
        $ledger = $selectedId !== ''
            ? $this->accounting->customerLedger($selectedId)
            : ['customer' => null, 'entries' => [], 'totalCharges' => 0.0, 'totalPaid' => 0.0, 'balance' => 0.0];

        $customerSummaries = $this->accounting->customerOutstanding();

        return view('ledgers.customer', [
            'customers' => $customers,
            'selectedId' => $selectedId,
            'customer' => $ledger['customer'],
            'entries' => $ledger['entries'],
            'totalCharges' => $ledger['totalCharges'],
            'totalPaid' => $ledger['totalPaid'],
            'balance' => $ledger['balance'],
            'customerSummaries' => $customerSummaries,
        ]);
    }

    public function printCustomerLedger(Request $request): View
    {
        $selectedId = (string) $request->query('customer', '');
        $ledger = $this->accounting->customerLedger($selectedId);
        abort_if(! $ledger['customer'], 404, 'Customer not found.');

        return view('print.customer-ledger', $ledger);
    }

    public function vendorLedger(Request $request): View
    {
        $vendors = Vendor::orderBy('vendor_name')->get();
        $selectedId = (string) $request->query('vendor', '');
        $rows = $this->accounting->vendorLedger($selectedId !== '' ? $selectedId : null);
        $vendor = $selectedId !== '' ? $vendors->firstWhere('id', $selectedId) : null;

        $debit = array_reduce($rows, fn (float $n, array $r) => $n + $r['debit'], 0.0);
        $credit = array_reduce($rows, fn (float $n, array $r) => $n + $r['credit'], 0.0);
        $closing = ! empty($rows) ? (float) $rows[array_key_last($rows)]['balance_payable'] : 0.0;

        return view('ledgers.vendor', compact('vendors', 'selectedId', 'vendor', 'rows', 'debit', 'credit', 'closing'));
    }

    public function printVendorLedger(Request $request): View
    {
        $selectedId = (string) $request->query('vendor', '');
        $vendor = $selectedId !== '' ? Vendor::find($selectedId) : null;
        $rows = $this->accounting->vendorLedger($selectedId !== '' ? $selectedId : null);

        $title = $vendor
            ? 'Vendor Ledger — '.$vendor->vendor_name
            : 'Vendor Ledger — All Vendors';

        $cols = [
            ['vendor_name', 'Vendor'],
            ['transaction_date', 'Date'],
            ['transaction_type', 'Type'],
            ['reference', 'Reference'],
            ['description', 'Description'],
            ['debit', 'Debit'],
            ['credit', 'Credit'],
            ['balance_payable', 'Payable balance'],
        ];

        $formattedRows = array_map(fn (array $r) => [
            'vendor_name' => $r['vendor_name'],
            'transaction_date' => CrmFormat::fmtDate($r['transaction_date']),
            'transaction_type' => $r['transaction_type'],
            'reference' => $r['reference'],
            'description' => $r['description'],
            'debit' => CrmFormat::money($r['debit']),
            'credit' => CrmFormat::money($r['credit']),
            'balance_payable' => CrmFormat::money($r['balance_payable']),
        ], $rows);

        return view('print.table', [
            'title' => $title,
            'cols' => $cols,
            'rows' => $formattedRows,
        ]);
    }

    public function accountsLedger(): View
    {
        $rows = $this->accounting->allAccountsLedger();

        return view('ledgers.accounts', compact('rows'));
    }

    public function printAccountsLedger(): View
    {
        $rows = $this->accounting->allAccountsLedger();
        $cols = [
            ['account_type', 'Account'],
            ['account_name', 'Name'],
            ['transaction_date', 'Date'],
            ['transaction_type', 'Type'],
            ['reference', 'Reference'],
            ['description', 'Description'],
            ['debit', 'Debit'],
            ['credit', 'Credit'],
        ];

        return view('print.table', [
            'title' => 'All Accounts Ledger',
            'cols' => $cols,
            'rows' => $rows,
            'moneyCols' => ['debit', 'credit'],
            'dateCols' => ['transaction_date'],
        ]);
    }

    public function outstanding(): View
    {
        $customerRows = $this->accounting->customerOutstanding();
        $vendorRows = $this->accounting->vendorOutstanding();

        return view('ledgers.outstanding', compact('customerRows', 'vendorRows'));
    }

    public function printOutstanding(Request $request): View
    {
        $kind = $request->query('kind', 'customer');
        if ($kind === 'vendor') {
            return view('print.table', [
                'title' => 'Vendor Outstanding',
                'cols' => [
                    ['vendor_name', 'Vendor'],
                    ['phone', 'Phone'],
                    ['total_purchases', 'Purchases'],
                    ['total_payments', 'Payments'],
                    ['outstanding_balance', 'Payable'],
                ],
                'rows' => $this->accounting->vendorOutstanding(),
                'moneyCols' => ['total_purchases', 'total_payments', 'outstanding_balance'],
            ]);
        }

        return view('print.table', [
            'title' => 'Customer Outstanding',
            'cols' => [
                ['customer_name', 'Customer'],
                ['phone', 'Phone'],
                ['total_bookings', 'Bookings'],
                ['total_payments', 'Payments'],
                ['outstanding_balance', 'Outstanding'],
                ['account_status', 'Status'],
            ],
            'rows' => $this->accounting->customerOutstanding(),
            'moneyCols' => ['total_bookings', 'total_payments', 'outstanding_balance'],
        ]);
    }

    public function incomeExpense(): View
    {
        $rows = $this->accounting->incomeExpenseSummary();
        $details = $this->accounting->incomeExpenseDetails();

        return view('ledgers.income-expense', array_merge(['rows' => $rows], $details));
    }

    public function printIncomeExpense(): View
    {
        return view('print.table', [
            'title' => 'Income & Expenses',
            'cols' => [
                ['customer_receipts', 'Customer receipts'],
                ['vendor_payments', 'Vendor payments'],
                ['business_expenses', 'Business expenses'],
                ['net_cash_movement', 'Net cash movement'],
            ],
            'rows' => $this->accounting->incomeExpenseSummary(),
            'moneyCols' => ['customer_receipts', 'vendor_payments', 'business_expenses', 'net_cash_movement'],
        ]);
    }
}
