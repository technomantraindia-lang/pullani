<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Vendor;
use App\Models\VendorTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;

class CrmFormat
{
    public static function money(float|int|string|null $amount): string
    {
        $val = (float) ($amount ?? 0);
        $sign = $val < 0 ? '-' : '';
        $abs = abs($val);
        $formatted = number_format($abs, 2, '.', '');
        [$intPart, $decPart] = explode('.', $formatted);

        if (strlen($intPart) > 3) {
            $lastThree = substr($intPart, -3);
            $rest = substr($intPart, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $intPart = $rest.','.$lastThree;
        }

        return $sign.'₹'.$intPart.'.'.$decPart;
    }

    public static function fmtDate(?string $date): string
    {
        if (! $date) {
            return '—';
        }

        try {
            return Carbon::parse($date)->format('j/n/Y');
        } catch (\Throwable) {
            return $date;
        }
    }

    public static function amountInWords(float|int|string|null $amount): string
    {
        $n = (int) round((float) ($amount ?? 0));
        if ($n === 0) {
            return 'Zero Rupees Only';
        }

        $one = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $ten = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $under1000 = static function (int $x) use ($one, $ten): string {
            $s = '';
            if ($x >= 100) {
                $s .= $one[(int) floor($x / 100)].' Hundred';
                $x %= 100;
                if ($x > 0) {
                    $s .= ' ';
                }
            }
            if ($x >= 20) {
                $s .= $ten[(int) floor($x / 10)];
                if ($x % 10 > 0) {
                    $s .= ' '.$one[$x % 10];
                }
            } elseif ($x > 0) {
                $s .= $one[$x];
            }

            return $s;
        };

        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [1, '']] as [$v, $label]) {
            $q = (int) floor($n / $v);
            if ($q > 0) {
                $parts[] = $under1000($q).($label !== '' ? ' '.$label : '');
                $n %= $v;
            }
        }

        return implode(' ', $parts).' Rupees Only';
    }

    public static function normalizedPhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) ($phone ?? ''));
        if (strlen($digits) === 10) {
            return '91'.$digits;
        }

        return $digits;
    }

    public static function whatsappUrl(?string $phone, string $message): ?string
    {
        $normalized = self::normalizedPhone($phone);
        if ($normalized === '') {
            return null;
        }

        return 'https://wa.me/'.$normalized.'?text='.rawurlencode($message);
    }

    public static function parseInvoiceDescription(?string $description): array
    {
        $raw = (string) ($description ?? '');
        if (str_starts_with($raw, 'PHINV1:')) {
            $decoded = json_decode(substr($raw, 7), true);
            if (is_array($decoded)) {
                return $decoded + ['items' => [], 'discount' => 0];
            }
        }

        return ['items' => [], 'discount' => 0];
    }

    public static function parseInvoiceNotes(?string $notes): array
    {
        $raw = (string) ($notes ?? '');
        if (str_starts_with($raw, 'PHMETA1:')) {
            $decoded = json_decode(substr($raw, 8), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    public static function invoiceTaxBreakdown(Invoice $invoice): array
    {
        $parsed = self::parseInvoiceDescription($invoice->description);
        $meta = self::parseInvoiceNotes($invoice->notes);

        $gstRate = (float) ($meta['gst_rate'] ?? $parsed['gst_rate'] ?? 0);
        $gstAmount = round((float) ($meta['gst_amount'] ?? $parsed['gst_amount'] ?? 0), 2);
        $gstRuleId = $meta['gst_rule_id'] ?? $parsed['gst_rule_id'] ?? null;
        $gstRuleName = (string) ($meta['gst_rule_name'] ?? $parsed['gst_rule_name'] ?? '');
        $gstSac = (string) ($meta['gst_hsn_sac'] ?? $parsed['gst_hsn_sac'] ?? '');
        $discount = (float) ($meta['discount'] ?? $parsed['discount'] ?? 0);

        $total = (float) ($invoice->invoice_amount ?? 0);
        if (isset($meta['taxable_amount']) || isset($parsed['taxable_amount'])) {
            $baseAmount = (float) ($meta['taxable_amount'] ?? $parsed['taxable_amount']);
        } else {
            $baseAmount = max(0.0, round($total - $gstAmount, 2));
        }

        $subtotal = isset($parsed['subtotal']) ? (float) $parsed['subtotal'] : ($baseAmount + $discount);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'base_amount' => $baseAmount,
            'gst_rule_id' => $gstRuleId,
            'gst_rule_name' => $gstRuleName,
            'gst_hsn_sac' => $gstSac,
            'gst_rate' => $gstRate,
            'gst_amount' => $gstAmount,
            'total_amount' => $total,
        ];
    }

    public static function bookingMessage(string $type, Customer $customer, ?Booking $booking): string
    {
        $total = (float) ($booking?->final_amount ?? $booking?->total_amount ?? 0);
        $received = $booking ? (float) $booking->payments()->sum('amount') : 0.0;
        $balance = max(0, $total - $received);
        $latest = $booking ? $booking->payments()->orderByDesc('payment_date')->first() : null;
        $ref = $booking ? $booking->referenceLabel() : '—';
        $destination = $booking?->package_description ?: 'your holiday';
        $start = $booking?->travel_start_date;
        $end = $booking?->travel_end_date;

        return match ($type) {
            'booking_confirmation' => self::formatBookingConfirmationText($customer, $booking),
            'payment_received' => self::formatPaymentConfirmationText($customer, $booking, $latest),
            'balance_due' => "Dear {$customer->full_name},\n\nA friendly reminder for booking {$ref} ({$destination}). Booking value: ".self::money($total).'. Amount received: '.self::money($received).'. Balance payable: '.self::money($balance).". Kindly arrange the balance by the agreed due date. Please contact us if you need assistance.\n\nRegards, Pullani Holidays",
            'documents' => "Dear {$customer->full_name},\n\nYour travel documents for booking {$ref} are ready. Please review the attached documents carefully and keep a copy accessible during your journey. Thank you for choosing Pullani Holidays.",
            'departure' => "Dear {$customer->full_name},\n\nYour holiday is approaching! Booking reference: {$ref}. Destination: {$destination}. Travel dates: ".($start ?: 'TBC').' to '.($end ?: 'TBC').". Please review your travel documents, check-in requirements and baggage allowance before departure. Wishing you a wonderful journey!\n\nPullani Holidays",
            default => "Dear {$customer->full_name},\n\nThis is an update regarding your Pullani Holidays booking {$ref}. Current tour details: {$destination}. Travel dates: ".($start ?: 'TBC').' to '.($end ?: 'TBC').'. Please contact us if you have any questions.',
        };
    }

    public static function customerWhatsappText(Customer $customer): string
    {
        return "Dear {$customer->full_name},\n\nGreetings from Pullani Holidays! How may we assist you with your holiday plans?\n\nTHINK 5 STAR THINK PULLANI HOLIDAYS";
    }

    public static function paymentWhatsappText(Payment $payment): string
    {
        $booking = $payment->booking;
        $customer = $payment->customer ?? $booking?->customer;

        return self::formatPaymentConfirmationText($customer, $booking, $payment);
    }

    /**
     * Build a status-customized WhatsApp message for a booking row.
     */
    public static function bookingStatusWhatsappText(Booking $booking): string
    {
        $customer = $booking->customer ?? new Customer(['full_name' => 'Customer']);
        $status = (string) ($booking->booking_status ?: 'Enquiry');

        if ($status === 'Confirmed') {
            return self::formatBookingConfirmationText($customer, $booking);
        }

        return self::formatBookingStatusMessage($status, $customer, $booking);
    }

    /**
     * Extract normalized booking details and payment totals for WhatsApp templates.
     *
     * @return array<string, mixed>
     */
    private static function bookingSnapshot(Customer $customer, ?Booking $booking): array
    {
        $travelDates = collect([$booking?->travel_start_date, $booking?->travel_end_date])
            ->filter()
            ->implode(' - ');

        $totalAmount = (float) ($booking?->final_amount ?? $booking?->total_amount ?? 0);
        $receivedAmount = $booking
            ? (float) ($booking->relationLoaded('payments') ? $booking->payments->sum('amount') : $booking->payments()->sum('amount'))
            : 0.0;

        $flightLines = [];
        if ($booking?->flight_name) {
            $flightLines[] = "Flight: {$booking->flight_name}";
        }
        if ($booking?->flight_pnr) {
            $flightLines[] = "PNR: {$booking->flight_pnr}";
        }
        if ($booking?->flight_departure_date) {
            $flightLines[] = "Departure Date: {$booking->flight_departure_date}";
        }
        if ($booking?->flight_return_date) {
            $flightLines[] = "Return Date: {$booking->flight_return_date}";
        }
        if ($booking?->flight_sector) {
            $flightLines[] = "Route / Timing: {$booking->flight_sector}";
        }

        $flightSection = $flightLines !== []
            ? "\n\n*Flight Schedule:*\n--------------------------------\n".implode("\n", $flightLines)
            : '';

        return [
            'customerName' => $customer->full_name ?: 'Customer',
            'tourType' => $booking?->tour_type ?: 'Domestic',
            'packageName' => $booking?->package_description ?: $booking?->package?->package_name ?: 'Holiday Package',
            'destination' => $booking?->package?->destination ?: ($booking?->package_description ?: 'As per itinerary'),
            'travelDates' => $travelDates !== '' ? $travelDates : 'To be confirmed',
            'travellers' => $booking?->passenger_count ? (string) $booking->passenger_count : '—',
            'totalAmount' => $totalAmount,
            'receivedAmount' => $receivedAmount,
            'balanceAmount' => max(0.0, $totalAmount - $receivedAmount),
            'ref' => $booking ? $booking->referenceLabel() : '—',
            'flightSection' => $flightSection,
        ];
    }

    private static function formatBookingStatusMessage(string $status, Customer $customer, ?Booking $booking): string
    {
        $s = self::bookingSnapshot($customer, $booking);

        $templates = [
            'Enquiry' => [
                'headline' => '*HOLIDAY ENQUIRY & PACKAGE DETAILS*',
                'intro' => "Thank you for enquiring with us for your upcoming holiday. Here are your curated package details for quick reference.",
                'closing' => "Please let us know if you would like any customization or wish to confirm this booking with us.",
            ],
            'On Tour' => [
                'headline' => '*HAVE A WONDERFUL JOURNEY!*',
                'intro' => "We hope you are having a memorable holiday! Our team is always available to assist you throughout your trip.",
                'closing' => "For any on-tour support, hotel/transfer coordination or urgent assistance, feel free to call or message us anytime.",
            ],
            'Completed' => [
                'headline' => '*WELCOME BACK FROM YOUR HOLIDAY!*',
                'intro' => "Thank you for travelling with Pullani Holidays. We hope you had a safe, joyful and memorable trip.",
                'closing' => "We would love to hear your feedback and look forward to planning your next holiday soon!",
            ],
            'Cancelled' => [
                'headline' => '*BOOKING CANCELLATION UPDATE*',
                'intro' => "This is to confirm that your booking has been marked as Cancelled as per update in our records.",
                'closing' => "Please reach out to our team for any refund/credit settlement details or if you wish to reschedule your trip.",
            ],
        ];

        $cfg = $templates[$status] ?? [
            'headline' => '*BOOKING STATUS UPDATE*',
            'intro' => "Here is the latest update on your holiday booking ({$s['ref']}) - Current Status: *{$status}*.",
            'closing' => "Please contact us if you need any assistance or have questions regarding your booking.",
        ];

        return "*PULLANI HOLIDAYS*\n"
            ."*ISO 9001:2015 CERTIFIED COMPANY*\n"
            ."*Estd. 2018*\n\n"
            ."{$cfg['headline']}\n\n"
            ."Dear {$s['customerName']},\n\n"
            ."Greetings from *PULLANI HOLIDAYS!*\n\n"
            ."{$cfg['intro']}\n\n"
            ."*Booking Details:*\n"
            ."--------------------------------\n"
            ."Booking No.: {$s['ref']}\n"
            ."Status: {$status}\n"
            ."Tour Type: {$s['tourType']}\n"
            ."Package: {$s['packageName']}\n"
            ."Travel Dates: {$s['travelDates']}\n"
            ."Travellers: {$s['travellers']}\n"
            ."Destination: {$s['destination']}\n"
            .'Package Amount: '.self::money($s['totalAmount'])."\n"
            .'Amount Received: '.self::money($s['receivedAmount'])."\n"
            .'Balance Amount: '.self::money($s['balanceAmount']).$s['flightSection']."\n\n"
            ."{$cfg['closing']}\n\n"
            ."*We Plan. You Explore. You Make Memories.*\n\n"
            ."Warm Regards,\n"
            ."*TEAM PULLANI HOLIDAYS*\n\n"
            ."Phone: +91 9960000083\n"
            ."Website: www.pullaniholidays.com\n\n"
            .'*THINK HOLIDAYS THINK PULLANI HOLIDAYS*';
    }

    private static function formatBookingConfirmationText(Customer $customer, ?Booking $booking): string
    {
        $s = self::bookingSnapshot($customer, $booking);

        return "*PULLANI HOLIDAYS*\n"
            ."*ISO 9001:2015 CERTIFIED COMPANY*\n"
            ."*Estd. 2018*\n\n"
            ."*BOOKING CONFIRMED!*\n\n"
            ."Dear {$s['customerName']},\n\n"
            ."Greetings from *PULLANI HOLIDAYS!*\n\n"
            ."Thank you for choosing us for your upcoming holiday. We are delighted to confirm your booking and appreciate the trust you have placed in us.\n\n"
            ."*YOUR HOLIDAY JOURNEY BEGINS HERE!*\n\n"
            ."*Booking Details:*\n"
            ."--------------------------------\n"
            ."Booking No.: {$s['ref']}\n"
            ."Status: Confirmed\n"
            ."Tour Type: {$s['tourType']}\n"
            ."Package: {$s['packageName']}\n"
            ."Travel Dates: {$s['travelDates']}\n"
            ."Travellers: {$s['travellers']}\n"
            ."Destination: {$s['destination']}\n"
            .'Package Amount: '.self::money($s['totalAmount'])."\n"
            .'Amount Received: '.self::money($s['receivedAmount'])."\n"
            .'Balance Amount: '.self::money($s['balanceAmount']).$s['flightSection']."\n\n"
            ."*OUR COMMITMENT TO YOU*\n\n"
            ."- Carefully planned holiday experiences.\n"
            ."- Quality service and professional assistance.\n"
            ."- Dedicated support before and during your journey.\n"
            ."- Memorable experiences with attention to every detail.\n\n"
            ."Our team will keep you updated regarding hotel confirmations, flight details, travel documents and your final itinerary.\n\n"
            ."Thank you for making *PULLANI HOLIDAYS* a part of your travel memories.\n\n"
            ."*We Plan. You Explore. You Make Memories.*\n\n"
            ."Warm Regards,\n"
            ."*TEAM PULLANI HOLIDAYS*\n\n"
            ."Phone: +91 9960000083\n"
            ."Website: www.pullaniholidays.com\n\n"
            .'*THINK HOLIDAYS THINK PULLANI HOLIDAYS*';
    }

    private static function formatPaymentConfirmationText(?Customer $customer, ?Booking $booking, ?Payment $payment): string
    {
        $customerName = $customer?->full_name ?: 'Customer';
        $packageName = $booking?->package_description
            ?: $booking?->package?->package_name
            ?: 'Holiday Package';

        $travelDate = collect([$booking?->travel_start_date, $booking?->travel_end_date])
            ->filter()
            ->implode(' to ');
        if ($travelDate === '') {
            $travelDate = 'To be confirmed';
        }

        $totalPackageCost = (float) ($booking?->final_amount ?? $booking?->total_amount ?? 0);
        $currentPayment = (float) ($payment?->amount ?? 0);
        $totalReceived = $booking
            ? (float) ($booking->relationLoaded('payments') ? $booking->payments->sum('amount') : $booking->payments()->sum('amount'))
            : $currentPayment;
        $previousPayments = max(0.0, $totalReceived - $currentPayment);
        $outstandingBalance = max(0.0, $totalPackageCost - $totalReceived);

        $bookingRef = $booking ? $booking->referenceLabel() : '—';
        $paymentDate = $payment?->payment_date ?: now()->toDateString();
        $paymentMode = $payment?->payment_method ?: 'Cash / UPI / Bank Transfer';

        return "*PULLANI HOLIDAYS*\n"
            ."*ISO 9001:2015 CERTIFIED COMPANY*\n"
            ."*Estd. 2018*\n\n"
            ."*PAYMENT RECEIVED SUCCESSFULLY!*\n\n"
            ."Dear {$customerName},\n\n"
            ."Greetings from *PULLANI HOLIDAYS!*\n\n"
            ."We are pleased to confirm that we have successfully received your payment. Thank you for your payment and for choosing Pullani Holidays for your upcoming holiday.\n\n"
            ."*PAYMENT DETAILS*\n"
            ."--------------------------------\n"
            ."Customer Name: {$customerName}\n"
            ."Booking No.: {$bookingRef}\n"
            ."Holiday Package: {$packageName}\n"
            ."Travel Date: {$travelDate}\n\n"
            .'Payment Received: '.self::money($currentPayment)."\n"
            ."Payment Date: {$paymentDate}\n"
            ."Payment Mode: {$paymentMode}\n\n"
            ."*BOOKING ACCOUNT SUMMARY*\n"
            ."--------------------------------\n"
            .'Total Package Cost: '.self::money($totalPackageCost)."\n"
            .'Previous Payments: '.self::money($previousPayments)."\n"
            .'Current Payment: '.self::money($currentPayment)."\n\n"
            .'Outstanding Balance: '.self::money($outstandingBalance)."\n\n"
            ."Your payment has been recorded in our accounts.\n\n"
            ."We truly appreciate your trust in us and look forward to creating wonderful holiday memories with you.\n\n"
            ."*We Plan. You Explore. You Make Memories.*\n\n"
            ."Warm Regards,\n"
            ."*TEAM PULLANI HOLIDAYS*\n\n"
            ."Phone: +91 9960000083\n"
            ."Website: www.pullaniholidays.com\n\n"
            .'*THINK 5 STAR THINK PULLANI HOLIDAYS*';
    }

    public static function invoiceWhatsappText(Invoice $invoice): string
    {
        $booking = $invoice->booking;
        $customer = $invoice->customer ?? $booking?->customer;
        $customerName = $customer?->full_name ?: 'Customer';

        $parsed = self::parseInvoiceDescription($invoice->description);
        $firstItemDesc = trim((string) ($parsed['items'][0]['description'] ?? ''));
        $packageName = $booking?->package_description
            ?: $booking?->package?->package_name
            ?: ($firstItemDesc !== '' ? $firstItemDesc : 'Travel Package');

        $travelDates = collect([$booking?->travel_start_date, $booking?->travel_end_date])
            ->filter()
            ->implode(' to ');
        if ($travelDates === '') {
            $travelDates = 'To be confirmed';
        }

        $taxBreakdown = self::invoiceTaxBreakdown($invoice);
        $baseAmount = (float) $taxBreakdown['base_amount'];
        $gstRate = (float) $taxBreakdown['gst_rate'];
        $gstAmount = (float) $taxBreakdown['gst_amount'];
        $gstRuleName = trim((string) $taxBreakdown['gst_rule_name']);
        $totalAmount = (float) ($invoice->invoice_amount ?? 0);
        $receivedAmount = $booking ? (float) $booking->payments()->sum('amount') : 0.0;
        $balanceAmount = max(0.0, $totalAmount - $receivedAmount);

        $gstRateLabel = $gstRate > 0
            ? number_format($gstRate, $gstRate == (int) $gstRate ? 0 : 2).'%'
            : '0%';
        $gstTextLines = ($gstRate > 0 || $gstAmount > 0)
            ? 'Invoice Amount: '.self::money($baseAmount)."\n"
                .'GST ('.($gstRuleName !== '' ? $gstRuleName.' ' : '')."{$gstRateLabel}): ".self::money($gstAmount)."\n"
            : '';

        $invoiceNo = $invoice->invoice_number ?: '—';
        $invoiceDate = $invoice->invoice_date ?: '—';
        $pdfShareUrl = url(URL::signedRoute('invoices.public-view', $invoice, absolute: false));

        return "*PULLANI HOLIDAYS*\n"
            ."*ISO 9001:2015 CERTIFIED COMPANY*\n"
            ."*Estd. 2018*\n\n"
            ."Dear {$customerName},\n\n"
            ."Greetings from *PULLANI HOLIDAYS!*\n\n"
            ."Thank you for choosing us for your holiday arrangements.\n\n"
            ."Please find your invoice PDF link below for the travel package booked with us:\n\n"
            ."*View / Download Invoice PDF:*\n{$pdfShareUrl}\n\n"
            ."*INVOICE DETAILS*\n"
            ."--------------------------------\n"
            ."Invoice No.: {$invoiceNo}\n"
            ."Invoice Date: {$invoiceDate}\n"
            ."Package: {$packageName}\n"
            ."Travel Dates: {$travelDates}\n\n"
            .$gstTextLines
            .'Total Invoice Amount: '.self::money($totalAmount)."\n"
            .'Amount Received: '.self::money($receivedAmount)."\n"
            .'Outstanding Balance: '.self::money($balanceAmount)."\n\n"
            ."Kindly check the invoice and keep it safely for your records.\n\n"
            ."We appreciate your trust in Pullani Holidays and assure you of our best services and support throughout your journey.\n\n"
            ."For any clarification or assistance, please feel free to contact us.\n\n"
            ."*We Plan. You Explore. You Make Memories.*\n\n"
            ."Warm Regards,\n"
            ."*TEAM PULLANI HOLIDAYS*\n\n"
            ."Phone: +91 9960000083\n"
            ."Website: www.pullaniholidays.com\n\n"
            .'*THINK 5 STAR THINK PULLANI HOLIDAYS*';
    }

    public static function customerLedgerWhatsappText(Customer $customer, float $totalCharges, float $totalPaid, float $balance): string
    {
        $name = $customer->full_name ?: 'Customer';
        $pdfShareUrl = url(URL::signedRoute('customer-ledger.public-view', $customer, absolute: false));
        $balanceLabel = $balance >= 0 ? 'Outstanding Balance' : 'Advance Balance';

        return "*PULLANI HOLIDAYS*\n"
            ."*ISO 9001:2015 CERTIFIED COMPANY*\n"
            ."*Estd. 2018*\n\n"
            ."Dear {$name},\n\n"
            ."Greetings from *PULLANI HOLIDAYS!*\n\n"
            ."Please find your customer ledger statement PDF link below:\n\n"
            ."*View / Download Customer Ledger PDF:*\n"
            ."{$pdfShareUrl}\n\n"
            ."*LEDGER SUMMARY*\n"
            ."--------------------------------\n"
            .'Total Booking Charges: '.self::money($totalCharges)."\n"
            .'Payments Received: '.self::money($totalPaid)."\n"
            ."{$balanceLabel}: ".self::money(abs($balance))."\n\n"
            ."*We Plan. You Explore. You Make Memories.*\n\n"
            ."Warm Regards,\n"
            ."*TEAM PULLANI HOLIDAYS*\n\n"
            ."Phone: +91 9960000083\n"
            ."Website: www.pullaniholidays.com\n\n"
            .'*THINK 5 STAR THINK PULLANI HOLIDAYS*';
    }

    public static function vendorLedgerWhatsappText(Vendor $vendor, float $debit, float $credit, float $closing): string
    {
        $name = $vendor->vendor_name ?: 'Vendor';
        $pdfShareUrl = url(URL::signedRoute('vendor-ledger.public-view', $vendor, absolute: false));
        $closingLabel = $closing >= 0 ? 'Closing Payable' : 'Advance Balance';

        return "*PULLANI HOLIDAYS*\n"
            ."*ISO 9001:2015 CERTIFIED COMPANY*\n"
            ."*Estd. 2018*\n\n"
            ."Dear {$name},\n\n"
            ."Greetings from *PULLANI HOLIDAYS!*\n\n"
            ."Please find your vendor ledger statement PDF link below:\n\n"
            ."*View / Download Vendor Ledger PDF:*\n"
            ."{$pdfShareUrl}\n\n"
            ."*VENDOR LEDGER SUMMARY*\n"
            ."--------------------------------\n"
            .'Total Purchases (Credit): '.self::money($credit)."\n"
            .'Payments to Vendor (Debit): '.self::money($debit)."\n"
            ."{$closingLabel}: ".self::money(abs($closing))."\n\n"
            ."Warm Regards,\n"
            ."*ACCOUNTS DEPARTMENT*\n"
            ."PULLANI HOLIDAYS\n\n"
            ."Phone: +91 9960000083\n"
            ."Website: www.pullaniholidays.com\n\n"
            .'*THINK 5 STAR THINK PULLANI HOLIDAYS*';
    }

    public static function vendorPaymentWhatsappText(VendorTransaction $tx): string
    {
        $vendor = $tx->vendor;
        $booking = $tx->booking;
        $vendorName = $vendor?->vendor_name ?: 'Vendor';
        $bookingRef = $booking ? $booking->referenceLabel() : '—';
        $packageName = $booking?->package_description
            ?: $booking?->package?->package_name
            ?: ($tx->description ?: 'Vendor Services');
        $customerName = $booking?->customer?->full_name ?: '—';
        $paymentDate = $tx->transaction_date ?: now()->toDateString();
        $paymentMode = $tx->payment_method ?: 'Bank Transfer / UPI / Cash';
        $reference = $tx->reference ?: '—';
        $currentPayment = (float) ($tx->amount ?? 0);

        $vendorTx = collect();
        if ($tx->vendor_id) {
            $vendorTx = ($vendor && $vendor->relationLoaded('transactions'))
                ? $vendor->transactions
                : VendorTransaction::where('vendor_id', $tx->vendor_id)->get();
        }

        $scopedTx = $vendorTx;
        if ($tx->booking_id) {
            $bookingPurchases = $vendorTx
                ->where('booking_id', $tx->booking_id)
                ->where('transaction_type', '!=', 'Payment to Vendor');
            if ($bookingPurchases->isNotEmpty()) {
                $scopedTx = $vendorTx->where('booking_id', $tx->booking_id);
            }
        }

        $totalPayable = (float) $scopedTx
            ->where('transaction_type', '!=', 'Payment to Vendor')
            ->sum('amount');
        $totalPaidAll = (float) $scopedTx
            ->where('transaction_type', 'Payment to Vendor')
            ->sum('amount');
        $previousPayments = max(0.0, $totalPaidAll - $currentPayment);
        $remainingOutstanding = max(0.0, $totalPayable - $totalPaidAll);

        return "*PULLANI HOLIDAYS*\n"
            ."*ISO 9001:2015 CERTIFIED COMPANY*\n"
            ."*Estd. 2018*\n\n"
            ."Dear {$vendorName},\n\n"
            ."Greetings from *PULLANI HOLIDAYS!*\n\n"
            ."This is to confirm that we have successfully processed a payment towards your services.\n\n"
            ."*VENDOR PAYMENT CONFIRMATION*\n"
            ."--------------------------------\n"
            ."Vendor Name: {$vendorName}\n"
            ."Booking No.: {$bookingRef}\n"
            ."Booking / Package: {$packageName}\n"
            ."Customer / Group Name: {$customerName}\n"
            ."Payment Date: {$paymentDate}\n\n"
            .'Total Payable Amount: '.self::money($totalPayable)."\n"
            .'Previous Payments: '.self::money($previousPayments)."\n"
            .'*Current Payment: '.self::money($currentPayment)."*\n\n"
            .'Remaining Outstanding: '.self::money($remainingOutstanding)."\n\n"
            ."Payment Mode: {$paymentMode}\n"
            ."Transaction Reference: {$reference}\n\n"
            ."Kindly acknowledge receipt of the payment and update your accounts accordingly.\n\n"
            ."We appreciate your continued association and support. We look forward to maintaining a successful business relationship.\n\n"
            ."Thank you for being a valued business partner of *PULLANI HOLIDAYS*.\n\n"
            ."Warm Regards,\n"
            ."*ACCOUNTS DEPARTMENT*\n"
            ."PULLANI HOLIDAYS\n\n"
            ."Phone: +91 9960000083\n"
            ."Website: www.pullaniholidays.com\n\n"
            .'*THINK 5 STAR THINK PULLANI HOLIDAYS*';
    }
}
