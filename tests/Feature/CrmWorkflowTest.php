<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\GstRule;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorTransaction;
use App\Support\CrmFormat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CrmWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'admin']);
    }

    public function test_login_and_all_crm_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in to CRM')->assertSee('favicon.ico?v=')->assertDontSee('Forgot password?');

        $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $routes = [
            '/dashboard',
            '/leads',
            '/customers',
            '/bookings',
            '/payments',
            '/customer-checklist',
            '/communications',
            '/invoices',
            '/packages',
            '/vendors',
            '/vendor-transactions',
            '/vendor-payments',
            '/expenses',
            '/customer-ledger',
            '/vendor-ledger',
            '/accounts-ledger',
            '/outstanding',
            '/income-expense',
            '/settings',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($this->user)->get($uri)->assertOk();
        }
    }

    public function test_lead_crud_export_print_and_convert(): void
    {
        $this->actingAs($this->user)->post('/leads', [
            'customer_name' => 'Rahul Sharma',
            'phone' => '9876543210',
            'email' => 'rahul@example.com',
            'city' => 'Nashik',
            'destination' => 'Dubai Tour',
            'travel_date' => '2026-12-25',
            'passenger_count' => 4,
            'estimated_value' => 120000,
            'status' => 'New',
            'priority' => 'Hot',
        ])->assertRedirect('/leads');

        $lead = Lead::firstOrFail();
        $this->assertEquals('Rahul Sharma', $lead->customer_name);

        $this->actingAs($this->user)->patch("/leads/{$lead->id}/status", [
            'status' => 'Quotation Sent',
        ])->assertRedirect('/leads');
        $this->assertEquals('Quotation Sent', $lead->fresh()->status);

        $this->actingAs($this->user)->get('/leads/export')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=utf-8');

        $this->actingAs($this->user)->get('/leads/print')->assertOk()->assertSee('Rahul Sharma');

        $this->actingAs($this->user)->post("/leads/{$lead->id}/convert")
            ->assertRedirect('/leads');

        $lead->refresh();
        $this->assertEquals('Converted', $lead->status);
        $this->assertNotNull($lead->converted_customer_id);
        $this->assertNotNull($lead->converted_booking_id);

        $customer = Customer::findOrFail($lead->converted_customer_id);
        $booking = Booking::findOrFail($lead->converted_booking_id);
        $this->assertEquals('Rahul Sharma', $customer->full_name);
        $this->assertEquals(120000.0, $booking->final_amount);
    }

    public function test_booking_payment_invoice_ledger_and_settings_flow(): void
    {
        $customer = Customer::create([
            'full_name' => 'Priya Patil',
            'phone' => '9960000083',
            'email' => 'priya@example.com',
            'city' => 'Nashik',
        ]);

        $this->actingAs($this->user)->post('/bookings', [
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-101',
            'booking_date' => '2026-12-10',
            'passenger_count' => 2,
            'package_description' => 'Kerala 5N/6D',
            'total_amount' => 50000,
            'discount' => 5000,
            'booking_status' => 'Confirmed',
        ])->assertRedirect('/bookings');

        $booking = Booking::firstOrFail();
        $this->assertEquals(45000.0, $booking->final_amount);
        $this->assertEquals(45000.0, $booking->balance_amount);

        $this->actingAs($this->user)->post('/payments', [
            'booking_id' => $booking->id,
            'payment_date' => '2026-12-12',
            'amount' => 15000,
            'payment_method' => 'UPI',
            'transaction_reference' => 'UPI-991',
        ])->assertRedirect('/payments');

        $booking->refresh();
        $this->assertEquals(15000.0, $booking->amount_received);
        $this->assertEquals(30000.0, $booking->balance_amount);

        $this->actingAs($this->user)->post('/invoices', [
            'invoice_number' => 'INV-2026-001',
            'booking_id' => $booking->id,
            'invoice_date' => '2026-12-12',
            'due_date' => '2026-12-20',
            'items' => [
                ['description' => 'Kerala Tour Package', 'qty' => 2, 'rate' => 25000, 'remarks' => 'Deluxe'],
            ],
            'discount' => 5000,
            'payment_mode' => 'RTGS / NEFT / UPI',
            'transaction_reference' => 'UPI-991',
            'additional_notes' => 'Advance received',
        ])->assertRedirect('/invoices');

        $invoice = Invoice::firstOrFail();
        $this->assertEquals(45000.0, $invoice->invoice_amount);
        $this->assertStringStartsWith('PHINV1:', $invoice->description);
        $this->assertStringStartsWith('PHMETA1:', $invoice->notes);

        $this->actingAs($this->user)->get("/invoices/{$invoice->id}/print")
            ->assertOk()
            ->assertSee('INV-2026-001')
            ->assertSee('BANDHAN BANK')
            ->assertSee('Forty Five Thousand Rupees Only')
            ->assertSee('print-color-adjust:exact', false);

        $this->actingAs($this->user)->get("/invoices/{$invoice->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $vendor = Vendor::create(['vendor_name' => 'Taj Travels', 'phone' => '8669992866']);

        $this->actingAs($this->user)->post('/vendor-transactions', [
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'Purchase / Package Cost',
            'transaction_date' => '2026-12-11',
            'amount' => 30000,
            'reference' => 'BILL-1',
        ])->assertRedirect('/vendor-transactions');

        $this->actingAs($this->user)->post('/vendor-transactions', [
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'Payment to Vendor',
            'transaction_date' => '2026-12-13',
            'amount' => 10000,
            'payment_method' => 'Bank Transfer',
            'reference' => 'NEFT-2',
            '_redirect' => '/vendor-payments',
        ])->assertRedirect('/vendor-payments');

        $this->actingAs($this->user)->post('/expenses', [
            'expense_date' => '2026-12-14',
            'category' => 'Office',
            'description' => 'Internet Bill',
            'amount' => 1200,
            'payment_method' => 'UPI',
        ])->assertRedirect('/expenses');

        $this->actingAs($this->user)->get("/customer-ledger?customer={$customer->id}")
            ->assertOk()
            ->assertSee('Priya Patil')
            ->assertSee('₹30,000.00');

        $this->actingAs($this->user)->get("/customer-ledger/print?customer={$customer->id}")
            ->assertOk()
            ->assertSee('PULLANI HOLIDAYS — CUSTOMER LEDGER');

        $this->actingAs($this->user)->get("/vendor-ledger?vendor={$vendor->id}")
            ->assertOk()
            ->assertSee('Taj Travels')
            ->assertSee('₹20,000.00');

        $this->actingAs($this->user)->get('/vendor-ledger/print?vendor='.$vendor->id)->assertOk();
        $this->actingAs($this->user)->get('/accounts-ledger/print')->assertOk();
        $this->actingAs($this->user)->get('/outstanding')
            ->assertOk()
            ->assertSee('data-outstanding-tab="customer"', false)
            ->assertSee('data-outstanding-tab="vendor"', false)
            ->assertSee('id="vendOutstandingPane" class="hidden"', false);
        $this->actingAs($this->user)->get('/outstanding?tab=vendor')
            ->assertOk()
            ->assertSee('id="custOutstandingPane" class="hidden"', false)
            ->assertSee('id="vendOutstandingPane" class=""', false);
        $this->actingAs($this->user)->get('/outstanding/print?kind=customer')->assertOk();
        $this->actingAs($this->user)->get('/outstanding/print?kind=vendor')->assertOk();
        $this->actingAs($this->user)->get('/income-expense')
            ->assertOk()
            ->assertSee('Cash Flow Breakdown')
            ->assertSee('Cash Allocation')
            ->assertSee('Cash Flow Ledger')
            ->assertSee('Internet Bill');
        $this->actingAs($this->user)->get('/income-expense/print')->assertOk();
        $this->actingAs($this->user)->get('/communications')
            ->assertOk()
            ->assertSee('data-comm-tab="messages"', false)
            ->assertSee('data-comm-tab="checklist"', false)
            ->assertSee('id="commChecklistPane" class="hidden"', false);
        $this->actingAs($this->user)->get('/communications?tab=checklist')
            ->assertOk()
            ->assertSee('id="commMessagesPane" class="hidden"', false)
            ->assertSee('id="commChecklistPane" class=""', false);

        $this->actingAs($this->user)->post('/settings', [
            'gst_enabled' => '1',
            'seller_gstin' => '27ABCDE1234F1Z5',
            'seller_state' => 'Maharashtra',
            'seller_state_code' => '27',
        ])->assertRedirect('/settings');

        $this->actingAs($this->user)->get('/settings')
            ->assertOk()
            ->assertSee('GST Invoicing: Enabled');

        $this->actingAs($this->user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Booking Trend')
            ->assertSee('Bookings by Status');

        $this->actingAs($this->user)->get('/search?q=Priya')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Priya Patil']);
    }

    public function test_indian_currency_and_words_formatting(): void
    {
        $this->assertEquals('₹1,23,456.00', CrmFormat::money(123456));
        $this->assertEquals('One Lakh Twenty Three Thousand Four Hundred Fifty Six Rupees Only', CrmFormat::amountInWords(123456));
    }

    public function test_invoice_whatsapp_message_uses_estd_2018_and_full_breakdown(): void
    {
        $customer = Customer::create([
            'full_name' => 'Aarav Shah',
            'phone' => '9876501234',
        ]);

        $booking = Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-777',
            'booking_date' => '2026-12-16',
            'travel_start_date' => '2027-01-10',
            'travel_end_date' => '2027-01-15',
            'package_description' => 'Bali Honeymoon Special',
            'total_amount' => 100000,
            'final_amount' => 100000,
            'balance_amount' => 60000,
            'booking_status' => 'Confirmed',
        ]);

        $booking->payments()->create([
            'customer_id' => $customer->id,
            'payment_date' => '2026-12-16',
            'amount' => 40000,
            'payment_method' => 'UPI',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-WA-001',
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'invoice_date' => '2026-12-16',
            'description' => 'PHINV1:'.json_encode([
                'items' => [['description' => 'Bali Honeymoon Special', 'qty' => 1, 'rate' => 100000, 'amount' => 100000]],
                'subtotal' => 100000,
                'discount' => 0,
                'taxable_amount' => 100000,
                'gst_rule_name' => 'Tour Package GST',
                'gst_rate' => 5,
                'gst_amount' => 5000,
            ]),
            'notes' => 'PHMETA1:'.json_encode([
                'discount' => 0,
                'taxable_amount' => 100000,
                'gst_rule_name' => 'Tour Package GST',
                'gst_rate' => 5,
                'gst_amount' => 5000,
            ]),
            'invoice_amount' => 105000,
        ]);

        $msg = CrmFormat::invoiceWhatsappText($invoice);

        $this->assertStringContainsString('*Estd. 2018*', $msg);
        $this->assertStringNotContainsString('Since 2018', $msg);
        $this->assertStringContainsString('Dear Aarav Shah,', $msg);
        $this->assertStringContainsString('Invoice No.: INV-WA-001', $msg);
        $this->assertStringContainsString('Package: Bali Honeymoon Special', $msg);
        $this->assertStringContainsString('Travel Dates: 2027-01-10 to 2027-01-15', $msg);
        $this->assertStringContainsString('Invoice Amount: ₹1,00,000.00', $msg);
        $this->assertStringContainsString('GST (Tour Package GST 5%): ₹5,000.00', $msg);
        $this->assertStringContainsString('Total Invoice Amount: ₹1,05,000.00', $msg);
        $this->assertStringContainsString('Amount Received: ₹40,000.00', $msg);
        $this->assertStringContainsString('Outstanding Balance: ₹65,000.00', $msg);
        $this->assertStringContainsString('*TEAM PULLANI HOLIDAYS*', $msg);
        $this->assertStringContainsString('Phone: +91 9960000083', $msg);
        $this->assertStringContainsString('Website: www.pullaniholidays.com', $msg);
        $this->assertStringContainsString('/invoice-share/'.$invoice->id, $msg);

        // Public signed invoice view (with OG link preview tags) & PDF download
        $this->get('/invoice-share/'.$invoice->id)->assertStatus(403);

        $shareUrl = URL::signedRoute('invoices.public-view', $invoice, absolute: false);
        $this->get($shareUrl)
            ->assertOk()
            ->assertSee('og:title', false)
            ->assertSee('og:image', false)
            ->assertSee('Invoice INV-WA-001 (PDF)')
            ->assertSee('Taxable / Invoice Amount')
            ->assertSee('GST (Tour Package GST 5%)')
            ->assertSee('₹5,000.00')
            ->assertDontSee('Download PDF')
            ->assertSee('Print / Save PDF');

        $pdfShareUrl = URL::signedRoute('invoices.public-pdf', $invoice, absolute: false);
        $pdfRes = $this->get($pdfShareUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $pdfRes->getContent()));

        // Payment confirmation WhatsApp text (Previous + Current + Balance)
        $firstPayment = $booking->payments()->firstOrFail();
        $secondPayment = $booking->payments()->create([
            'customer_id' => $customer->id,
            'payment_date' => '2026-12-17',
            'amount' => 25000,
            'payment_method' => 'Bank Transfer',
        ]);
        $payMsg = CrmFormat::paymentWhatsappText($secondPayment);
        $this->assertStringContainsString('*PAYMENT RECEIVED SUCCESSFULLY!*', $payMsg);
        $this->assertStringContainsString('*Estd. 2018*', $payMsg);
        $this->assertStringContainsString('Customer Name: Aarav Shah', $payMsg);
        $this->assertStringContainsString('Booking No.: '.$booking->referenceLabel(), $payMsg);
        $this->assertStringContainsString('Holiday Package: Bali Honeymoon Special', $payMsg);
        $this->assertStringContainsString('Payment Received: ₹25,000.00', $payMsg);
        $this->assertStringContainsString('Payment Mode: Bank Transfer', $payMsg);
        $this->assertStringContainsString('Total Package Cost: ₹1,00,000.00', $payMsg);
        $this->assertStringContainsString('Previous Payments: ₹40,000.00', $payMsg);
        $this->assertStringContainsString('Current Payment: ₹25,000.00', $payMsg);
        $this->assertStringContainsString('Outstanding Balance: ₹35,000.00', $payMsg);
        $this->assertStringContainsString('*TEAM PULLANI HOLIDAYS*', $payMsg);
        $this->assertNotEquals($firstPayment->id, $secondPayment->id);

        // Booking confirmation WhatsApp text
        $booking->update(['passenger_count' => 4]);
        $bookMsg = CrmFormat::bookingMessage('booking_confirmation', $customer, $booking->fresh('payments'));
        $this->assertStringContainsString('*BOOKING CONFIRMED!*', $bookMsg);
        $this->assertStringContainsString('*Estd. 2018*', $bookMsg);
        $this->assertStringContainsString('Dear Aarav Shah,', $bookMsg);
        $this->assertStringContainsString('Booking No.: '.$booking->referenceLabel(), $bookMsg);
        $this->assertStringContainsString('Status: Confirmed', $bookMsg);
        $this->assertStringContainsString('Package: Bali Honeymoon Special', $bookMsg);
        $this->assertStringContainsString('Travel Dates: 2027-01-10 - 2027-01-15', $bookMsg);
        $this->assertStringContainsString('Travellers: 4', $bookMsg);
        $this->assertStringContainsString('Package Amount: ₹1,00,000.00', $bookMsg);
        $this->assertStringContainsString('Amount Received: ₹65,000.00', $bookMsg);
        $this->assertStringContainsString('Balance Amount: ₹35,000.00', $bookMsg);
        $this->assertStringContainsString('*OUR COMMITMENT TO YOU*', $bookMsg);
        $this->assertStringContainsString('*THINK HOLIDAYS THINK PULLANI HOLIDAYS*', $bookMsg);
    }

    public function test_gst_rules_apply_to_invoices_and_display_columns(): void
    {
        $customer = Customer::create([
            'full_name' => 'Karan Mehta',
            'phone' => '9822001122',
        ]);

        $booking = Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-901',
            'booking_date' => '2026-12-16',
            'package_description' => 'Goa 3N/4D',
            'total_amount' => 10000,
            'final_amount' => 10000,
            'balance_amount' => 10000,
            'booking_status' => 'Confirmed',
        ]);

        $this->actingAs($this->user)->post('/settings/gst-rules', [
            'name' => 'Tour Package GST',
            'rate' => 5,
            'hsn_sac' => '998552',
            'is_default' => '1',
        ])->assertRedirect('/settings');

        $rule = GstRule::firstOrFail();
        $this->assertTrue($rule->is_default);

        $this->actingAs($this->user)->post('/invoices', [
            'invoice_number' => 'INV-GST-001',
            'booking_id' => $booking->id,
            'invoice_date' => '2026-12-16',
            'items' => [
                ['description' => 'Goa Tour Package', 'qty' => 1, 'rate' => 10000, 'remarks' => ''],
            ],
            'discount' => 0,
        ])->assertRedirect('/invoices');

        $invoice = Invoice::where('invoice_number', 'INV-GST-001')->firstOrFail();
        $this->assertEquals(10500.0, (float) $invoice->invoice_amount);

        $breakdown = CrmFormat::invoiceTaxBreakdown($invoice);
        $this->assertEquals(10000.0, $breakdown['base_amount']);
        $this->assertEquals(5.0, $breakdown['gst_rate']);
        $this->assertEquals(500.0, $breakdown['gst_amount']);
        $this->assertEquals(10500.0, $breakdown['total_amount']);

        $this->actingAs($this->user)->get('/invoices')
            ->assertOk()
            ->assertSee('Invoice Amount')
            ->assertSee('GST')
            ->assertSee('Total Amount')
            ->assertSee('₹10,000.00')
            ->assertSee('₹500.00')
            ->assertSee('₹10,500.00');

        $this->actingAs($this->user)->get("/invoices/{$invoice->id}/print")
            ->assertOk()
            ->assertSee('GST (Tour Package GST 5%)')
            ->assertSee('₹500.00')
            ->assertSee('₹10,500.00');

        // Verify backfilling an existing non-GST invoice via Apply Default Rule
        $legacyInvoice = Invoice::create([
            'invoice_number' => 'INV-LEGACY-001',
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'invoice_date' => '2026-12-16',
            'description' => 'PHINV1:'.json_encode(['items' => [['description' => 'Legacy Tour', 'qty' => 1, 'rate' => 20000, 'amount' => 20000]], 'subtotal' => 20000, 'discount' => 0]),
            'notes' => 'PHMETA1:'.json_encode(['discount' => 0]),
            'invoice_amount' => 20000,
        ]);

        $this->actingAs($this->user)->post('/settings/gst-rules/apply-existing')
            ->assertRedirect('/settings');

        $legacyInvoice->refresh();
        $this->assertEquals(21000.0, (float) $legacyInvoice->invoice_amount);
    }

    public function test_booking_inline_status_update_and_status_customized_whatsapp_messages(): void
    {
        $customer = Customer::create([
            'full_name' => 'Priya Nair',
            'phone' => '9876501234',
        ]);

        $booking = Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-777',
            'booking_date' => '2026-12-16',
            'travel_start_date' => '2027-02-01',
            'travel_end_date' => '2027-02-06',
            'passenger_count' => 2,
            'package_description' => 'Kerala Backwaters 5N/6D',
            'total_amount' => 50000,
            'final_amount' => 50000,
            'balance_amount' => 50000,
            'booking_status' => 'Enquiry',
        ]);

        $this->actingAs($this->user)->get('/bookings')
            ->assertOk()
            ->assertSee('name="booking_status"', false)
            ->assertSee('action="'.route('bookings.status', $booking).'"', false)
            ->assertSee('Send Enquiry message on WhatsApp');

        $expectedHeadlines = [
            'Enquiry' => '*HOLIDAY ENQUIRY & PACKAGE DETAILS*',
            'Confirmed' => '*BOOKING CONFIRMED!*',
            'On Tour' => '*HAVE A WONDERFUL JOURNEY!*',
            'Completed' => '*WELCOME BACK FROM YOUR HOLIDAY!*',
            'Cancelled' => '*BOOKING CANCELLATION UPDATE*',
        ];

        foreach ($expectedHeadlines as $status => $headline) {
            $this->actingAs($this->user)->patch("/bookings/{$booking->id}/status", [
                'booking_status' => $status,
            ])->assertRedirect('/bookings');

            $booking->refresh();
            $this->assertSame($status, $booking->booking_status);

            $text = CrmFormat::bookingStatusWhatsappText($booking);
            $this->assertStringContainsString($headline, $text);
            $this->assertStringContainsString('Booking No.: PH-777', $text);
            $this->assertStringContainsString('Priya Nair', $text);
            $this->assertStringContainsString('Kerala Backwaters 5N/6D', $text);
            $this->assertStringContainsString('*TEAM PULLANI HOLIDAYS*', $text);
        }

        // Invalid status should fail validation
        $this->actingAs($this->user)->patch("/bookings/{$booking->id}/status", [
            'booking_status' => 'InvalidStatus',
        ])->assertSessionHasErrors('booking_status');
    }

    public function test_vendor_payment_confirmation_whatsapp_format(): void
    {
        $customer = Customer::create([
            'full_name' => 'Rohan Verma',
            'phone' => '9811122233',
        ]);

        $booking = Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-888',
            'booking_date' => '2026-12-16',
            'package_description' => 'Singapore Family 4N/5D',
            'total_amount' => 120000,
            'final_amount' => 120000,
            'balance_amount' => 120000,
            'booking_status' => 'Confirmed',
        ]);

        $vendor = Vendor::create([
            'vendor_name' => 'Horizon DMC Singapore',
            'phone' => '9899001122',
        ]);

        VendorTransaction::create([
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'Purchase / Package Cost',
            'transaction_date' => '2026-12-15',
            'amount' => 80000,
            'description' => 'Singapore hotel & sightseeing package',
        ]);

        VendorTransaction::create([
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'Payment to Vendor',
            'transaction_date' => '2026-12-16',
            'amount' => 30000,
            'payment_method' => 'UPI',
            'reference' => 'UPI-1001',
        ]);

        $currentPayment = VendorTransaction::create([
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'Payment to Vendor',
            'transaction_date' => '2026-12-17',
            'amount' => 25000,
            'payment_method' => 'Bank Transfer',
            'reference' => 'NEFT-9988',
        ]);

        $msg = CrmFormat::vendorPaymentWhatsappText($currentPayment->fresh(['vendor.transactions', 'booking.customer']));
        $this->assertStringContainsString('*VENDOR PAYMENT CONFIRMATION*', $msg);
        $this->assertStringContainsString('*Estd. 2018*', $msg);
        $this->assertStringContainsString('Dear Horizon DMC Singapore,', $msg);
        $this->assertStringContainsString('Vendor Name: Horizon DMC Singapore', $msg);
        $this->assertStringContainsString('Booking No.: PH-888', $msg);
        $this->assertStringContainsString('Booking / Package: Singapore Family 4N/5D', $msg);
        $this->assertStringContainsString('Customer / Group Name: Rohan Verma', $msg);
        $this->assertStringContainsString('Total Payable Amount: ₹80,000.00', $msg);
        $this->assertStringContainsString('Previous Payments: ₹30,000.00', $msg);
        $this->assertStringContainsString('*Current Payment: ₹25,000.00*', $msg);
        $this->assertStringContainsString('Remaining Outstanding: ₹25,000.00', $msg);
        $this->assertStringContainsString('Payment Mode: Bank Transfer', $msg);
        $this->assertStringContainsString('Transaction Reference: NEFT-9988', $msg);
        $this->assertStringContainsString('*ACCOUNTS DEPARTMENT*', $msg);
        $this->assertStringContainsString('*THINK 5 STAR THINK PULLANI HOLIDAYS*', $msg);

        $this->actingAs($this->user)->get('/vendor-payments')
            ->assertOk()
            ->assertSee('Horizon DMC Singapore');

        $this->actingAs($this->user)->get('/vendor-transactions')
            ->assertOk()
            ->assertSee('Horizon DMC Singapore');

        $this->actingAs($this->user)->get('/vendor-ledger')
            ->assertOk()
            ->assertSee('Download Vendor PDF');

        $this->actingAs($this->user)->get("/vendor-ledger/pdf?vendor={$vendor->id}")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->user)->get('/outstanding')
            ->assertOk()
            ->assertSee('Download Customer PDF')
            ->assertSee('Download Vendor PDF');

        $this->actingAs($this->user)->get('/outstanding/pdf?kind=customer')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->user)->get('/outstanding/pdf?kind=vendor')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->user)->get('/income-expense')
            ->assertOk()
            ->assertSee('Download Income &amp; Expense PDF', false);

        $this->actingAs($this->user)->get('/income-expense/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Public signed Vendor Ledger share view & PDF download
        $vendWa = CrmFormat::vendorLedgerWhatsappText($vendor, 55000, 80000, 25000);
        $this->assertStringContainsString('/vendor-ledger-share/'.$vendor->id, $vendWa);
        $this->get('/vendor-ledger-share/'.$vendor->id)->assertStatus(403);
        $this->get(URL::signedRoute('vendor-ledger.public-view', $vendor, absolute: false))
            ->assertOk()
            ->assertSee('og:title', false)
            ->assertSee('Download PDF');
        $this->get(URL::signedRoute('vendor-ledger.public-pdf', $vendor, absolute: false))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_booking_saves_tour_type_and_flight_schedule_details(): void
    {
        $customer = Customer::create([
            'full_name' => 'Siddharth Jain',
            'phone' => '9810011223',
        ]);

        $this->actingAs($this->user)->post('/bookings', [
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-2026-999',
            'booking_date' => '2026-12-17',
            'tour_type' => 'International',
            'travel_start_date' => '2027-03-01',
            'travel_end_date' => '2027-03-06',
            'passenger_count' => 2,
            'booking_status' => 'Confirmed',
            'package_description' => 'Thailand Phuket Krabi 5N/6D',
            'flight_name' => 'IndiGo 6E-1055',
            'flight_pnr' => 'XY78ZT',
            'flight_departure_date' => '2027-03-01',
            'flight_return_date' => '2027-03-06',
            'flight_sector' => 'BOM -> HKT -> BOM',
            'total_amount' => 95000,
            'discount' => 0,
        ])->assertRedirect('/bookings');

        $booking = Booking::where('booking_reference', 'PH-2026-999')->firstOrFail();
        $this->assertSame('International', $booking->tour_type);
        $this->assertSame('IndiGo 6E-1055', $booking->flight_name);
        $this->assertSame('XY78ZT', $booking->flight_pnr);
        $this->assertSame('2027-03-01', $booking->flight_departure_date);
        $this->assertSame('2027-03-06', $booking->flight_return_date);
        $this->assertSame('BOM -> HKT -> BOM', $booking->flight_sector);

        $this->actingAs($this->user)->get('/bookings')
            ->assertOk()
            ->assertSee('International')
            ->assertSee('PNR: XY78ZT');

        $msg = CrmFormat::bookingStatusWhatsappText($booking);
        $this->assertStringContainsString('Booking No.: PH-2026-999', $msg);
        $this->assertStringContainsString('Tour Type: International', $msg);
        $this->assertStringContainsString('*Flight Schedule:*', $msg);
        $this->assertStringContainsString('Flight: IndiGo 6E-1055', $msg);
        $this->assertStringContainsString('PNR: XY78ZT', $msg);
        $this->assertStringContainsString('Departure Date: 2027-03-01', $msg);
        $this->assertStringContainsString('Return Date: 2027-03-06', $msg);
        $this->assertStringContainsString('Route / Timing: BOM -> HKT -> BOM', $msg);
    }

    public function test_admin_can_create_edit_and_delete_employee_accounts(): void
    {
        // Ensure admin user has admin role and Employee Accounts page excludes admin accounts from table
        $this->user->update(['role' => 'admin']);
        $otherAdmin = User::factory()->create([
            'name' => 'Second Admin',
            'email' => 'second.admin@pullaniholidays.com',
            'role' => 'admin',
        ]);
        $this->actingAs($this->user)->get('/employees')
            ->assertOk()
            ->assertSee('+ Add Employee')
            ->assertSee('Create Employee Account')
            ->assertDontSee($otherAdmin->email);

        // Admin creates a new employee with custom login ID (email) and password
        $this->actingAs($this->user)->post('/employees', [
            'name' => 'Amit Kulkarni',
            'phone' => '+91 9822334455',
            'designation' => 'Tour Executive',
            'email' => 'amit@pullaniholidays.com',
            'password' => 'amit@1234',
        ])->assertRedirect('/employees');

        $employee = User::where('email', 'amit@pullaniholidays.com')->firstOrFail();
        $this->assertSame('Amit Kulkarni', $employee->name);
        $this->assertSame('employee', $employee->role);
        $this->assertSame('+91 9822334455', $employee->phone);
        $this->assertSame('Tour Executive', $employee->designation);

        // Employee logs in -> sees Employee Dashboard (Sales & CRM + Customer Ledger only)
        $this->actingAs($this->user)->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'email' => 'amit@pullaniholidays.com',
            'password' => 'amit@1234',
        ])->assertRedirect('/dashboard');

        $this->actingAs($employee)->get('/dashboard')
            ->assertOk()
            ->assertSee('Priority Lead Follow-ups')
            ->assertSee('Sales &amp; CRM', false)
            ->assertSee('Customer Ledger')
            ->assertDontSee('Booking Value')
            ->assertDontSee('Add Expense')
            ->assertDontSee('Vendors &amp; Expenses', false)
            ->assertDontSee('Vendor Ledger')
            ->assertDontSee('Income &amp; Expenses', false)
            ->assertDontSee('GST Settings')
            ->assertDontSee('Employee Accounts');

        $this->actingAs($employee)->get('/customer-ledger')->assertOk();

        // Direct Customer Ledger PDF download + Public signed WhatsApp share URL work cleanly
        $cust = Customer::create(['full_name' => 'No Delete Customer', 'phone' => '9812345678']);
        $this->actingAs($employee)->get("/customer-ledger/pdf?customer={$cust->id}")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $custWa = CrmFormat::customerLedgerWhatsappText($cust, 50000, 20000, 30000);
        $this->assertStringContainsString('/customer-ledger-share/'.$cust->id, $custWa);
        $this->get('/customer-ledger-share/'.$cust->id)->assertStatus(403);
        $this->get(URL::signedRoute('customer-ledger.public-view', $cust, absolute: false))
            ->assertOk()
            ->assertSee('og:title', false)
            ->assertSee('Download PDF');
        $this->get(URL::signedRoute('customer-ledger.public-pdf', $cust, absolute: false))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Employee cannot see Delete buttons or call DELETE routes on Customers / Leads / Bookings / Payments / Invoices / Packages
        $lead = Lead::create(['customer_name' => 'No Delete Lead', 'phone' => '9812345679', 'destination' => 'Goa']);

        $this->actingAs($this->user)->get('/customers')->assertOk()->assertSee('title="Delete customer"', false);
        $this->actingAs($employee)->get('/customers')->assertOk()->assertDontSee('title="Delete customer"', false);
        $this->actingAs($employee)->get('/leads')->assertOk()->assertDontSee('title="Delete lead"', false);
        $this->actingAs($employee)->delete("/customers/{$cust->id}")->assertForbidden();
        $this->actingAs($employee)->delete("/leads/{$lead->id}")->assertForbidden();

        foreach (['/vendors', '/vendor-transactions', '/vendor-payments', '/expenses', '/vendor-ledger', '/outstanding', '/income-expense', '/settings', '/employees'] as $restrictedUrl) {
            $this->actingAs($employee)->get($restrictedUrl)->assertForbidden();
        }

        // Admin can update employee details & reset password (role always stays employee)
        $this->actingAs($this->user)->put("/employees/{$employee->id}", [
            'name' => 'Amit R. Kulkarni',
            'phone' => '+91 9822334499',
            'designation' => 'Senior Tour Executive',
            'role' => 'admin',
            'email' => 'amit@pullaniholidays.com',
            'password' => 'newpass99',
        ])->assertRedirect('/employees');

        $employee->refresh();
        $this->assertSame('Amit R. Kulkarni', $employee->name);
        $this->assertSame('employee', $employee->role);

        // Admin cannot delete their own active account
        $this->actingAs($this->user)->delete("/employees/{$this->user->id}")
            ->assertRedirect('/employees')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->user->id]);

        // Admin deletes the employee account
        $this->actingAs($this->user)->delete("/employees/{$employee->id}")
            ->assertRedirect('/employees')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $employee->id]);
    }

    public function test_admin_can_download_full_account_excel_backup(): void
    {
        $customer = Customer::create([
            'full_name' => 'Vikram Joshi',
            'phone' => '9819255667',
            'city' => 'Thane',
        ]);

        Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-1048',
            'booking_date' => '2026-12-16',
            'tour_type' => 'International',
            'package_description' => 'Bali Honeymoon Special',
            'flight_pnr' => 'BALI99',
            'total_amount' => 90000,
            'final_amount' => 90000,
            'balance_amount' => 90000,
            'booking_status' => 'Confirmed',
        ]);

        Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-OLD-1',
            'booking_date' => '2026-11-01',
            'tour_type' => 'Domestic',
            'package_description' => 'Goa Weekend Trip',
            'flight_pnr' => 'GOA11',
            'total_amount' => 25000,
            'final_amount' => 25000,
            'balance_amount' => 25000,
            'booking_status' => 'Confirmed',
        ]);

        // Employee cannot open backup page or download full account backup
        $employee = User::factory()->create(['role' => 'employee']);
        $this->actingAs($employee)->get('/backup')->assertForbidden();
        $this->actingAs($employee)->get('/backup/excel')->assertForbidden();

        // Admin sees the backup button on Dashboard & Sidebar and can open dedicated /backup page
        $this->actingAs($this->user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Full Excel Backup');

        $this->actingAs($this->user)->get('/backup')
            ->assertOk()
            ->assertSee('Full Account Excel Backup')
            ->assertSee('Select Month')
            ->assertSee('Select Year')
            ->assertSee('Date Range')
            ->assertSee('Full Access')
            ->assertSee('Download Excel Backup (.xlsx)')
            ->assertDontSee('Included Excel Sheets')
            ->assertDontSee('Last 7 Days');

        $this->actingAs($this->user)->get('/settings')
            ->assertOk()
            ->assertDontSee('Download Full Excel Backup (.xlsx)');

        // Year-wise Excel export includes 2026 bookings when year=2026 and excludes them when year=2025
        $year2026Res = $this->actingAs($this->user)->get('/backup/excel?preset=year_pick&year=2026');
        $year2026Res->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $year2026Tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_y26_');
        file_put_contents($year2026Tmp, $year2026Res->getContent());
        $year2026Zip = new \ZipArchive;
        $this->assertTrue($year2026Zip->open($year2026Tmp) === true);
        $year2026BookingsXml = $year2026Zip->getFromName('xl/worksheets/sheet4.xml');
        $year2026Zip->close();
        @unlink($year2026Tmp);
        $this->assertIsString($year2026BookingsXml);
        $this->assertStringContainsString('PH-1048', $year2026BookingsXml);
        $this->assertStringContainsString('PH-OLD-1', $year2026BookingsXml);

        $year2025Res = $this->actingAs($this->user)->get('/backup/excel?preset=year_pick&year=2025');
        $year2025Res->assertOk();
        $year2025Tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_y25_');
        file_put_contents($year2025Tmp, $year2025Res->getContent());
        $year2025Zip = new \ZipArchive;
        $this->assertTrue($year2025Zip->open($year2025Tmp) === true);
        $year2025BookingsXml = $year2025Zip->getFromName('xl/worksheets/sheet4.xml');
        $year2025Zip->close();
        @unlink($year2025Tmp);
        $this->assertIsString($year2025BookingsXml);
        $this->assertStringNotContainsString('PH-1048', $year2025BookingsXml);

        // Month-wise Excel export includes December 2026 (PH-1048) and excludes November 2026 (PH-OLD-1)
        $monthRes = $this->actingAs($this->user)->get('/backup/excel?preset=month_pick&month=2026-12');
        $monthRes->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $monthTmp = tempnam(sys_get_temp_dir(), 'test_xlsx_month_');
        file_put_contents($monthTmp, $monthRes->getContent());
        $monthZip = new \ZipArchive;
        $this->assertTrue($monthZip->open($monthTmp) === true);
        $monthBookingsXml = $monthZip->getFromName('xl/worksheets/sheet4.xml');
        $monthZip->close();
        @unlink($monthTmp);

        $this->assertIsString($monthBookingsXml);
        $this->assertStringContainsString('PH-1048', $monthBookingsXml);
        $this->assertStringNotContainsString('PH-OLD-1', $monthBookingsXml);

        // Custom date range Excel export includes PH-1048 (2026-12-16) and excludes PH-OLD-1 (2026-11-01)
        $filteredRes = $this->actingAs($this->user)->get('/backup/excel?preset=custom&from_date=2026-12-01&to_date=2026-12-20');
        $filteredRes->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $filteredTmp = tempnam(sys_get_temp_dir(), 'test_xlsx_filtered_');
        file_put_contents($filteredTmp, $filteredRes->getContent());
        $filteredZip = new \ZipArchive;
        $this->assertTrue($filteredZip->open($filteredTmp) === true);
        $filteredBookingsXml = $filteredZip->getFromName('xl/worksheets/sheet4.xml');
        $filteredZip->close();
        @unlink($filteredTmp);

        $this->assertIsString($filteredBookingsXml);
        $this->assertStringContainsString('PH-1048', $filteredBookingsXml);
        $this->assertStringNotContainsString('PH-OLD-1', $filteredBookingsXml);

        $res = $this->actingAs($this->user)->get('/backup/excel');
        $res->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $binary = $res->getContent();
        $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tmp, $binary);

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $bookingsSheetXml = $zip->getFromName('xl/worksheets/sheet4.xml');
        $customersSheetXml = $zip->getFromName('xl/worksheets/sheet3.xml');
        $customerLedgerSheetXml = $zip->getFromName('xl/worksheets/sheet13.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($workbookXml);
        $this->assertStringContainsString('showSheetTabs="1"', $workbookXml);
        foreach (['Account Summary', 'Leads', 'Customers', 'Bookings', 'Payments', 'Invoices', 'Invoice Items', 'Packages', 'Vendors', 'Vendor Transactions', 'Vendor Payments', 'Expenses', 'Customer Ledger', 'Vendor Ledger', 'All Accounts Ledger', 'Customer Outstanding', 'Vendor Outstanding', 'Income &amp; Expenses', 'Expense Categories', 'Profit &amp; Loss (Booking)', 'Profit &amp; Loss (Customer)', 'User Accounts', 'GST &amp; Tax Settings'] as $sheetTitle) {
            $this->assertStringContainsString($sheetTitle, $workbookXml);
        }
        $this->assertIsString($customersSheetXml);
        $this->assertStringContainsString('Vikram Joshi', $customersSheetXml);
        $this->assertIsString($bookingsSheetXml);
        $this->assertStringContainsString('PH-1048', $bookingsSheetXml);
        $this->assertStringContainsString('PH-OLD-1', $bookingsSheetXml);
        $this->assertStringContainsString('BALI99', $bookingsSheetXml);
        $this->assertIsString($customerLedgerSheetXml);
        $this->assertStringContainsString('Vikram Joshi', $customerLedgerSheetXml);
        $this->assertStringContainsString('PH-1048', $customerLedgerSheetXml);
    }

    public function test_booking_linked_expenses_and_profit_loss_statement(): void
    {
        $customer = Customer::create([
            'full_name' => 'Ananya Deshmukh',
            'phone' => '9922388990',
        ]);

        $booking1 = Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-PNL-1',
            'booking_date' => '2026-12-16',
            'package_description' => 'Kerala 4N/5D',
            'total_amount' => 100000,
            'discount' => 0,
            'final_amount' => 100000,
            'balance_amount' => 100000,
            'booking_status' => 'Confirmed',
        ]);

        $booking2 = Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-PNL-2',
            'booking_date' => '2026-12-17',
            'package_description' => 'Goa Weekend 2N/3D',
            'total_amount' => 40000,
            'discount' => 0,
            'final_amount' => 40000,
            'balance_amount' => 40000,
            'booking_status' => 'Confirmed',
        ]);

        $vendor = Vendor::create(['vendor_name' => 'South India Travels', 'phone' => '9800011223']);

        // Vendor purchase on booking 1: 65,000 (Payment to Vendor 60,000 shouldn't affect P&L cost)
        VendorTransaction::create([
            'vendor_id' => $vendor->id,
            'booking_id' => $booking1->id,
            'transaction_type' => 'Purchase / Package Cost',
            'transaction_date' => '2026-12-16',
            'amount' => 65000,
        ]);
        VendorTransaction::create([
            'vendor_id' => $vendor->id,
            'booking_id' => $booking1->id,
            'transaction_type' => 'Payment to Vendor',
            'transaction_date' => '2026-12-16',
            'amount' => 60000,
        ]);

        // Vendor purchase on booking 2: 25,000
        VendorTransaction::create([
            'vendor_id' => $vendor->id,
            'booking_id' => $booking2->id,
            'transaction_type' => 'Purchase / Package Cost',
            'transaction_date' => '2026-12-17',
            'amount' => 25000,
        ]);

        // Booking-linked expense on booking 1: 5,000 -> Booking 1 Profit = 100,000 - 65,000 - 5,000 = 30,000
        $this->actingAs($this->user)->post('/expenses', [
            'booking_id' => $booking1->id,
            'expense_date' => '2026-12-16',
            'category' => 'Cab & Transfer',
            'description' => 'Airport pickup for Kerala tour',
            'amount' => 5000,
        ])->assertRedirect('/expenses');

        // Booking-linked expense on booking 2: 3,000 -> Booking 2 Profit = 40,000 - 25,000 - 3,000 = 12,000
        $this->actingAs($this->user)->post('/expenses', [
            'booking_id' => $booking2->id,
            'expense_date' => '2026-12-17',
            'category' => 'Sightseeing Tickets',
            'description' => 'Cruise tickets Goa',
            'amount' => 3000,
        ])->assertRedirect('/expenses');

        // General unallocated expense: 2,000 -> Customer total booking profit = 42,000, Overall net = 40,000
        $this->actingAs($this->user)->post('/expenses', [
            'expense_date' => '2026-12-17',
            'category' => 'Office Rent',
            'description' => 'Monthly office maintenance',
            'amount' => 2000,
        ])->assertRedirect('/expenses');

        $this->actingAs($this->user)->get('/expenses')
            ->assertOk()
            ->assertSee('PH-PNL-1')
            ->assertSee('General / Overhead')
            ->assertSee('expenseBookingFilter');

        $this->actingAs($this->user)->get('/profit-loss')
            ->assertOk()
            ->assertSee('Vendor Purchase')
            ->assertSee('PH-PNL-1')
            ->assertSee('PH-PNL-2')
            ->assertSee('Ananya Deshmukh')
            ->assertSee('₹30,000.00')
            ->assertSee('₹12,000.00')
            ->assertSee('₹42,000.00')
            ->assertSee('₹40,000.00');

        $this->actingAs($this->user)->get('/profit-loss/pdf?kind=booking')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->user)->get('/profit-loss/pdf?kind=customer')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $employee = User::factory()->create(['role' => 'employee']);
        $this->actingAs($employee)->get('/profit-loss')->assertForbidden();
        $this->actingAs($employee)->get('/profit-loss/pdf')->assertForbidden();
    }

    public function test_transaction_reference_must_be_unique_across_payments_vendors_and_expenses(): void
    {
        $customer = Customer::create([
            'full_name' => 'Rohan Mehta',
            'phone' => '9811122334',
        ]);

        $booking = Booking::create([
            'customer_id' => $customer->id,
            'booking_reference' => 'PH-UNIQ-1',
            'booking_date' => '2026-12-18',
            'package_description' => 'Dubai Tour',
            'total_amount' => 100000,
            'discount' => 0,
            'final_amount' => 100000,
            'balance_amount' => 100000,
            'booking_status' => 'Confirmed',
        ]);

        $vendor = Vendor::create([
            'vendor_name' => 'Dubai DMC Partners',
            'phone' => '9822233445',
        ]);

        // First payment with UTR-UNIQ-100 succeeds
        $this->actingAs($this->user)->post('/payments', [
            'booking_id' => $booking->id,
            'payment_date' => '2026-12-18',
            'amount' => 25000,
            'payment_method' => 'UPI',
            'transaction_reference' => 'UTR-UNIQ-100',
        ])->assertRedirect('/payments');

        $payment = Payment::where('transaction_reference', 'UTR-UNIQ-100')->firstOrFail();

        // Live API check catches duplicate (case-insensitive) and ignores own ID on edit
        $this->actingAs($this->user)
            ->getJson('/check-transaction-reference?reference=utr-uniq-100&ignore_type=payment')
            ->assertOk()
            ->assertJson(['duplicate' => true]);

        $this->actingAs($this->user)
            ->getJson("/check-transaction-reference?reference=UTR-UNIQ-100&ignore_type=payment&ignore_id={$payment->id}")
            ->assertOk()
            ->assertJson(['duplicate' => false]);

        // Duplicate payment with same reference (trimmed / different case) is rejected
        $this->actingAs($this->user)->post('/payments', [
            'booking_id' => $booking->id,
            'payment_date' => '2026-12-18',
            'amount' => 10000,
            'payment_method' => 'UPI',
            'transaction_reference' => '  utr-uniq-100  ',
        ])->assertSessionHasErrors('transaction_reference')
            ->assertSessionHas('duplicate_ref_popup');

        // Duplicate reference across Vendor Transactions is rejected
        $this->actingAs($this->user)->post('/vendor-transactions', [
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'Payment to Vendor',
            'transaction_date' => '2026-12-18',
            'amount' => 15000,
            'payment_method' => 'Bank Transfer',
            'reference' => 'UTR-UNIQ-100',
        ])->assertSessionHasErrors('reference')
            ->assertSessionHas('duplicate_ref_popup');

        // Duplicate reference across Expenses is rejected
        $this->actingAs($this->user)->post('/expenses', [
            'booking_id' => $booking->id,
            'expense_date' => '2026-12-18',
            'category' => 'Transfer',
            'description' => 'Cab payment',
            'amount' => 2500,
            'payment_method' => 'UPI',
            'reference' => 'utr-uniq-100',
        ])->assertSessionHasErrors('reference')
            ->assertSessionHas('duplicate_ref_popup');

        // Updating the original payment keeping its own reference succeeds
        $this->actingAs($this->user)->put("/payments/{$payment->id}", [
            'booking_id' => $booking->id,
            'payment_date' => '2026-12-18',
            'amount' => 30000,
            'payment_method' => 'UPI',
            'transaction_reference' => 'UTR-UNIQ-100',
        ])->assertRedirect('/payments');

        // Saving blank/empty reference multiple times still works (Cash payments without ref)
        $this->actingAs($this->user)->post('/payments', [
            'booking_id' => $booking->id,
            'payment_date' => '2026-12-18',
            'amount' => 5000,
            'payment_method' => 'Cash',
            'transaction_reference' => '',
        ])->assertRedirect('/payments');

        $this->actingAs($this->user)->post('/payments', [
            'booking_id' => $booking->id,
            'payment_date' => '2026-12-18',
            'amount' => 5000,
            'payment_method' => 'Cash',
            'transaction_reference' => '',
        ])->assertRedirect('/payments');
    }

    public function test_admin_can_view_profile_and_change_password(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $this->actingAs($employee)->get('/admin-profile')->assertForbidden();
        $this->actingAs($employee)->put('/admin-profile', ['name' => 'Test', 'email' => $employee->email])->assertForbidden();
        $this->actingAs($employee)->put('/admin-profile/password', [
            'current_password' => 'password',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertForbidden();

        $this->actingAs($this->user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Admin Profile')
            ->assertSee('Admin Profile &amp; Password', false);

        $this->actingAs($this->user)->get('/admin-profile')
            ->assertOk()
            ->assertSee('Profile Details')
            ->assertSee('Edit Profile')
            ->assertSee('Change Password')
            ->assertSee($this->user->email);

        // Admin updates profile details
        $this->actingAs($this->user)->put('/admin-profile', [
            'name' => 'Pullani Chief Admin',
            'email' => $this->user->email,
            'phone' => '9960000083',
            'designation' => 'Managing Director',
        ])->assertRedirect('/admin-profile')
            ->assertSessionHas('success');

        $this->user->refresh();
        $this->assertSame('Pullani Chief Admin', $this->user->name);
        $this->assertSame('9960000083', $this->user->phone);
        $this->assertSame('Managing Director', $this->user->designation);

        // Wrong current password is rejected
        $this->actingAs($this->user)->put('/admin-profile/password', [
            'current_password' => 'wrong-pass',
            'password' => 'Pullani@2027',
            'password_confirmation' => 'Pullani@2027',
        ])->assertSessionHasErrors('current_password');

        // Correct current password updates password cleanly
        $this->actingAs($this->user)->put('/admin-profile/password', [
            'current_password' => 'password',
            'password' => 'Pullani@2027',
            'password_confirmation' => 'Pullani@2027',
        ])->assertRedirect('/admin-profile')
            ->assertSessionHas('success');

        $this->user->refresh();
        $this->assertTrue(Hash::check('Pullani@2027', (string) $this->user->password));
    }
}
