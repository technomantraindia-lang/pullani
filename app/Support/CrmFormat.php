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
            'booking_confirmation' => "Dear {$customer->full_name},\n\nGreetings from Pullani Holidays! Your booking {$ref} for {$destination} is recorded. Travel dates: ".($start ?: 'To be confirmed').' to '.($end ?: 'To be confirmed').'. Booking value: '.self::money($total).". We look forward to planning a wonderful holiday for you.\n\nTHINK 5 STAR THINK PULLANI HOLIDAYS",
            'payment_received' => "Dear {$customer->full_name},\n\nThank you. We confirm receipt of ".self::money($latest?->amount ?? 0).' on '.($latest?->payment_date ?: now()->toDateString())." towards booking {$ref}. Total booking value: ".self::money($total).'. Total received: '.self::money($received).'. Balance payable: '.self::money($balance).".\n\nThank you for choosing Pullani Holidays.",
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
        $total = (float) ($booking?->final_amount ?? $booking?->total_amount ?? 0);
        $received = $booking ? (float) $booking->payments()->sum('amount') : (float) $payment->amount;
        $balance = max(0, $total - $received);
        $ref = $booking ? $booking->referenceLabel() : '—';

        return "Dear {$customer?->full_name},\n\nThank you. We confirm receipt of ".self::money($payment->amount).' on '.($payment->payment_date ?: now()->toDateString()).' via '.($payment->payment_method ?: 'the selected payment method')." towards booking {$ref}.\nBooking value: ".self::money($total)."\nTotal received: ".self::money($received)."\nBalance payable: ".self::money($balance)."\n\nThank you for choosing Pullani Holidays.";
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

    public static function vendorPaymentWhatsappText(VendorTransaction $tx): string
    {
        $vendor = $tx->vendor;
        $booking = $tx->booking;
        $bookingLine = $booking ? 'Related booking: '.$booking->referenceLabel()."\n" : '';

        return "Dear {$vendor?->vendor_name},\n\nThis is to confirm a payment made by Pullani Holidays.\nPayment date: ".($tx->transaction_date ?: '—')."\nAmount paid: ".self::money($tx->amount)."\nPayment mode: ".($tx->payment_method ?: '—')."\nReference: ".($tx->reference ?: '—')."\n{$bookingLine}Description: ".($tx->description ?: 'Vendor payment')."\n\nRegards, Pullani Holidays";
    }
}
