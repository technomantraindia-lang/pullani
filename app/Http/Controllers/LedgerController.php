<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Vendor;
use App\Services\AccountingService;
use App\Support\CrmFormat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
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

    public function pdfCustomerLedger(Request $request): Response
    {
        $selectedId = (string) $request->query('customer', '');
        $ledger = $this->accounting->customerLedger($selectedId);
        abort_if(! $ledger['customer'], 404, 'Customer not found.');

        return $this->renderCustomerLedgerPdf($ledger);
    }

    public function publicCustomerView(Customer $customer): View
    {
        $ledger = $this->accounting->customerLedger((string) $customer->id);
        $ledger['pdfDownloadUrl'] = url(URL::signedRoute('customer-ledger.public-pdf', $customer, absolute: false));

        return view('print.customer-ledger-public', $ledger);
    }

    public function publicCustomerPdf(Customer $customer): Response
    {
        $ledger = $this->accounting->customerLedger((string) $customer->id);

        return $this->renderCustomerLedgerPdf($ledger);
    }

    /**
     * @param array<string, mixed> $ledger
     */
    private function renderCustomerLedgerPdf(array $ledger): Response
    {
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $ledger['customer']->full_name);

        return Pdf::loadView('print.customer-ledger-pdf', $ledger)
            ->setPaper('a4', 'landscape')
            ->download("Pullani_Holidays_Customer_Ledger_{$safeName}.pdf");
    }

    public function vendorLedger(Request $request): View
    {
        return view('ledgers.vendor', $this->vendorLedgerData($request));
    }

    public function pdfVendorLedger(Request $request): Response
    {
        $data = $this->vendorLedgerData($request);
        $safeName = $data['vendor']
            ? preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $data['vendor']->vendor_name)
            : 'All_Vendors';

        return Pdf::loadView('print.vendor-ledger-pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download("Pullani_Holidays_Vendor_Ledger_{$safeName}.pdf");
    }

    public function publicVendorView(Vendor $vendor): View
    {
        $data = $this->vendorLedgerDataForVendor((string) $vendor->id, $vendor);
        $data['pdfDownloadUrl'] = url(URL::signedRoute('vendor-ledger.public-pdf', $vendor, absolute: false));

        return view('print.vendor-ledger-public', $data);
    }

    public function publicVendorPdf(Vendor $vendor): Response
    {
        $data = $this->vendorLedgerDataForVendor((string) $vendor->id, $vendor);
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $vendor->vendor_name);

        return Pdf::loadView('print.vendor-ledger-pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download("Pullani_Holidays_Vendor_Ledger_{$safeName}.pdf");
    }

    /**
     * @return array<string, mixed>
     */
    private function vendorLedgerDataForVendor(string $vendorId, Vendor $vendor): array
    {
        $rows = $this->accounting->vendorLedger($vendorId);
        $debit = array_reduce($rows, fn (float $n, array $r) => $n + $r['debit'], 0.0);
        $credit = array_reduce($rows, fn (float $n, array $r) => $n + $r['credit'], 0.0);
        $closing = ! empty($rows) ? (float) $rows[array_key_last($rows)]['balance_payable'] : 0.0;

        return [
            'vendors' => collect([$vendor]),
            'selectedId' => $vendorId,
            'vendor' => $vendor,
            'rows' => $rows,
            'debit' => $debit,
            'credit' => $credit,
            'closing' => $closing,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function vendorLedgerData(Request $request): array
    {
        $vendors = Vendor::orderBy('vendor_name')->get();
        $selectedId = (string) $request->query('vendor', '');
        $rows = $this->accounting->vendorLedger($selectedId !== '' ? $selectedId : null);
        $vendor = $selectedId !== '' ? $vendors->firstWhere('id', $selectedId) : null;

        $debit = array_reduce($rows, fn (float $n, array $r) => $n + $r['debit'], 0.0);
        $credit = array_reduce($rows, fn (float $n, array $r) => $n + $r['credit'], 0.0);
        $closing = ! empty($rows) ? (float) $rows[array_key_last($rows)]['balance_payable'] : 0.0;

        return compact('vendors', 'selectedId', 'vendor', 'rows', 'debit', 'credit', 'closing');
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

    public function pdfOutstanding(Request $request): Response
    {
        $kind = $request->query('kind', 'customer') === 'vendor' ? 'vendor' : 'customer';
        $rows = $kind === 'vendor'
            ? $this->accounting->vendorOutstanding()
            : $this->accounting->customerOutstanding();

        $totalGross = $kind === 'vendor'
            ? array_reduce($rows, fn (float $n, array $r) => $n + (float) ($r['total_purchases'] ?? 0), 0.0)
            : array_reduce($rows, fn (float $n, array $r) => $n + (float) ($r['total_bookings'] ?? 0), 0.0);
        $totalPaid = array_reduce($rows, fn (float $n, array $r) => $n + (float) ($r['total_payments'] ?? 0), 0.0);
        $totalOutstanding = array_reduce($rows, fn (float $n, array $r) => $n + (float) ($r['outstanding_balance'] ?? 0), 0.0);
        $dueCount = count(array_filter($rows, fn (array $r) => (float) ($r['outstanding_balance'] ?? 0) > 0));

        $file = $kind === 'vendor'
            ? 'Pullani_Holidays_Vendor_Outstanding.pdf'
            : 'Pullani_Holidays_Customer_Outstanding.pdf';

        return Pdf::loadView('print.outstanding-pdf', compact(
            'kind',
            'rows',
            'totalGross',
            'totalPaid',
            'totalOutstanding',
            'dueCount',
        ))->setPaper('a4', 'landscape')->download($file);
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

    public function pdfIncomeExpense(): Response
    {
        $details = $this->accounting->incomeExpenseDetails();

        return Pdf::loadView('print.income-expense-pdf', $details)
            ->setPaper('a4', 'landscape')
            ->download('Pullani_Holidays_Income_Expenses_Report.pdf');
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

    public function profitLoss(): View
    {
        return view('ledgers.profit-loss', $this->accounting->profitAndLossReport());
    }

    public function pdfProfitLoss(Request $request): Response
    {
        $kind = $request->query('kind', 'booking') === 'customer' ? 'customer' : 'booking';
        $report = $this->accounting->profitAndLossReport();
        $report['kind'] = $kind;

        $file = $kind === 'customer'
            ? 'Pullani_Holidays_Customer_Profit_Loss.pdf'
            : 'Pullani_Holidays_Booking_Profit_Loss.pdf';

        return Pdf::loadView('print.profit-loss-pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download($file);
    }
}
