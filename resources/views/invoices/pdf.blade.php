@use('App\Support\CrmFormat')
@php
$travel = collect([$booking?->travel_start_date, $booking?->travel_end_date])->filter()->implode(' - ');
$pax = $booking?->passenger_count ?? '—';
$terms = [
    'This invoice is issued for travel / holiday services booked with Pullani Holidays.',
    'Prices are based on the services confirmed at the time of booking and may change for amendments.',
    'Cancellation and refund terms are as per the applicable booking / package terms communicated to the customer.',
    'Any bank, payment gateway, currency conversion or third-party charges, if applicable, are payable by the customer.',
];
$logoPath = public_path('images/pullani-logo-pdf.jpg');
$logoSrc = file_exists($logoPath)
    ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath))
    : '';
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Invoice {{ $invoice->invoice_number }}</title>
<style>
@page { size: A4 portrait; margin: 6mm; }
* { box-sizing: border-box; }
body {
  font-family: 'DejaVu Sans', Arial, sans-serif;
  font-size: 9.5px;
  line-height: 1.32;
  color: #1d2938;
  margin: 0;
  padding: 0;
  background: #fff;
}
.sheet {
  width: 100%;
  border: 1px solid #cbd5df;
  padding: 12px 15px;
}
.header-table {
  width: 100%;
  border-collapse: collapse;
  border-bottom: 2.5px solid #d97706;
}
.header-table td {
  vertical-align: top;
  padding-bottom: 7px;
}
.invoice-logo {
  display: block;
  width: 145px;
  height: auto;
  margin: 0 0 3px 0;
}
.tag {
  color: #ef8b2c;
  font-size: 8.5px;
  font-weight: bold;
  letter-spacing: 1px;
  margin-bottom: 2px;
}
.invoice-title {
  text-align: right;
  font-size: 19px;
  font-weight: bold;
  color: #0d2b45;
  margin-bottom: 2px;
}
.small {
  font-size: 9px;
  line-height: 1.35;
  color: #536174;
  margin: 0;
}
.section {
  background: #0d2b45;
  color: #ffffff;
  font-weight: bold;
  font-size: 9.5px;
  letter-spacing: .3px;
  padding: 4px 8px;
  margin: 9px 0 5px;
  page-break-after: avoid;
}
.two-col {
  width: 100%;
  border-collapse: collapse;
  page-break-inside: avoid;
}
.two-col td {
  width: 50%;
  vertical-align: top;
  padding: 0 10px 0 0;
}
.two-col p {
  margin: 1.5px 0;
}
.label {
  font-weight: bold;
  color: #536174;
}
.service {
  width: 100%;
  border-collapse: collapse;
  margin-top: 3px;
}
.service th {
  background: #f3f6fa;
  color: #0d2b45;
  text-align: left;
  font-weight: bold;
}
.service th, .service td {
  border: 1px solid #cbd5df;
  padding: 4.5px 6px;
  vertical-align: top;
  font-size: 9.3px;
}
.num {
  text-align: right;
  white-space: nowrap;
}
.totals-wrap {
  width: 100%;
  border-collapse: collapse;
  margin-top: 4px;
  page-break-inside: avoid;
}
.totals {
  width: 270px;
  border-collapse: collapse;
  margin-left: auto;
}
.totals td {
  padding: 3.5px 7px;
  border-bottom: 1px solid #e2e8f0;
  font-size: 9.5px;
}
.grand td {
  font-size: 11.5px;
  font-weight: bold;
  background: #fff4e8;
  color: #0d2b45;
  border-bottom: 1px solid #e2e8f0;
}
.terms {
  padding-left: 16px;
  margin: 3px 0;
  page-break-inside: avoid;
}
.terms li {
  margin: 1.5px 0;
  font-size: 9px;
}
.sign-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 14px;
  page-break-inside: avoid;
}
.sign-table td {
  width: 50%;
  vertical-align: top;
}
.footer {
  text-align: center;
  border-top: 1px solid #cbd5df;
  padding-top: 6px;
  margin-top: 9px;
  color: #536174;
  font-size: 9px;
}
</style>
</head>
<body>
<div class="sheet">
<table class="header-table">
<tr>
<td style="width:62%">
@if($logoSrc)
<img class="invoice-logo" src="{{ $logoSrc }}" alt="Pullani Holidays">
@endif
<div class="tag">TRAVEL &amp; HOLIDAY SERVICES</div>
<p class="small">Website: www.pullaniholidays.com<br>Email: pullaniholidays@gmail.com<br>Phone: 9960000083, 8669992866, 02532945055<br>Address: 280/281, Second Floor, Viraj Trade Centre, Jail Road, Nashik Road, Nashik
@if(!empty($taxSetting?->seller_gstin))
<br><b>GSTIN:</b> {{ $taxSetting->seller_gstin }} ({{ $taxSetting->seller_state ?: 'Maharashtra' }} - {{ $taxSetting->seller_state_code ?: '27' }})
@endif
</p>
</td>
<td style="width:38%;text-align:right">
<div class="invoice-title">INVOICE</div>
<div class="small"><b>Invoice No.:</b> {{ $invoice->invoice_number }}<br><b>Invoice Date:</b> {{ $invoice->invoice_date }}<br><b>Due Date:</b> {{ $invoice->due_date ?: '—' }}</div>
</td>
</tr>
</table>

<div class="section">BILL TO / CUSTOMER DETAILS</div>
<table class="two-col">
<tr>
<td>
<p><span class="label">Customer Name:</span> {{ $customer?->full_name ?? '' }}</p>
<p><span class="label">Address:</span> {{ collect([$customer?->address, $customer?->city])->filter()->implode(', ') }}</p>
<p><span class="label">Phone:</span> {{ $customer?->phone ?? '' }}</p>
</td>
<td>
<p><span class="label">Travel Dates:</span> {{ $travel ?: '—' }}</p>
<p><span class="label">No. of Pax:</span> {{ $pax }}</p>
<p><span class="label">Booking No.:</span> {{ $booking ? $booking->referenceLabel() : '' }}</p>
</td>
</tr>
</table>

<div class="section">SERVICES / TRAVEL DETAILS</div>
<table class="service">
<thead>
<tr>
<th style="width:7%">S.No.</th>
<th style="width:39%">Description of Service</th>
<th class="num" style="width:8%">Qty.</th>
<th class="num" style="width:15%">Rate</th>
<th class="num" style="width:15%">Amount</th>
<th style="width:16%">Remarks</th>
</tr>
</thead>
<tbody>
@foreach($items as $i => $x)
@php
$qty = $x['qty'] ?? '';
$rate = (float) ($x['rate'] ?? 0);
$amount = (float) ($x['amount'] ?? ((float) ($x['qty'] ?? 0) * $rate));
@endphp
<tr>
<td>{{ $i + 1 }}</td>
<td>{{ $x['description'] ?? '' }}</td>
<td class="num">{{ $qty }}</td>
<td class="num">{{ CrmFormat::money($rate) }}</td>
<td class="num">{{ CrmFormat::money($amount) }}</td>
<td>{{ $x['remarks'] ?? '' }}</td>
</tr>
@endforeach
</tbody>
</table>

<p style="margin:5px 0 3px;font-size:9.3px"><b>Amount in Words:</b> {{ CrmFormat::amountInWords($grand) }}</p>

<table class="totals-wrap">
<tr>
<td>
<table class="totals">
<tr><td>Subtotal</td><td class="num">{{ CrmFormat::money($subtotal) }}</td></tr>
<tr><td>Discount</td><td class="num">{{ CrmFormat::money($discount) }}</td></tr>
@if(($gstAmount ?? 0) > 0 || ($gstRate ?? 0) > 0)
<tr><td>Taxable / Invoice Amount</td><td class="num">{{ CrmFormat::money($taxableAmount ?? ($subtotal - $discount)) }}</td></tr>
<tr><td>GST ({{ !empty($gstRuleName) ? $gstRuleName.' ' : '' }}{{ number_format((float) $gstRate, (float) $gstRate == (int) $gstRate ? 0 : 2) }}%)</td><td class="num">{{ CrmFormat::money($gstAmount ?? 0) }}</td></tr>
@endif
<tr class="grand"><td>Grand Total</td><td class="num">{{ CrmFormat::money($grand) }}</td></tr>
</table>
</td>
</tr>
</table>

<div class="section">PAYMENT DETAILS</div>
<table class="two-col">
<tr>
<td>
<p><b>Bank:</b> BANDHAN BANK</p>
<p><b>Account Name:</b> PULLANI HOLIDAYS</p>
<p><b>Account No.:</b> 10220011295662</p>
<p><b>IFSC:</b> BDBL0002075</p>
</td>
<td>
<p><b>Payment Mode:</b> {{ !empty($meta['payment_mode']) ? $meta['payment_mode'] : 'RTGS / NEFT / UPI' }}</p>
<p><b>Transaction Ref:</b> {{ !empty($meta['transaction_reference']) ? $meta['transaction_reference'] : '—' }}</p>
<p><b>Booking Payment Received:</b> {{ CrmFormat::money($bookingPaid) }}</p>
</td>
</tr>
</table>

<div class="section">TERMS &amp; CONDITIONS</div>
<ol class="terms">
@foreach($terms as $term)
<li>{{ $term }}</li>
@endforeach
</ol>

<table class="sign-table">
<tr>
<td><b>Customer Signature</b></td>
<td style="text-align:right">
<div style="display:inline-block;text-align:center">
<b>For PULLANI HOLIDAYS</b><br><br>
Authorised Signatory
</div>
</td>
</tr>
</table>

<div class="footer">Thank you for choosing Pullani Holidays — www.pullaniholidays.com</div>
</div>
</body>
</html>
