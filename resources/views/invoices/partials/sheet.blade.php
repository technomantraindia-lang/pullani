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
@endphp
<div class="sheet">
<div class="top">
<div>
<img class="invoice-logo" src="{{ asset('images/pullani-logo.png') }}" alt="Pullani Holidays">
<div class="tag">TRAVEL &amp; HOLIDAY SERVICES</div>
<p class="small">Website: www.pullaniholidays.com<br>Email: pullaniholidays@gmail.com<br>Phone: 9960000083, 8669992866, 02532945055<br>Address: 280/281, Second Floor, Viraj Trade Centre, Jail Road, Nashik Road, Nashik
@if(!empty($taxSetting?->seller_gstin))
<br><b>GSTIN:</b> {{ $taxSetting->seller_gstin }} ({{ $taxSetting->seller_state ?: 'Maharashtra' }} - {{ $taxSetting->seller_state_code ?: '27' }})
@endif
</p>
</div>
<div>
<div class="invoice-title">INVOICE</div>
<div class="small"><b>Invoice No.:</b> {{ $invoice->invoice_number }}<br><b>Invoice Date:</b> {{ $invoice->invoice_date }}<br><b>Due Date:</b> {{ $invoice->due_date ?: '—' }}</div>
</div>
</div>

<div class="section">BILL TO / CUSTOMER DETAILS</div>
<div class="grid">
<div>
<p><span class="label">Customer Name:</span> {{ $customer?->full_name ?? '' }}</p>
<p><span class="label">Address:</span> {{ collect([$customer?->address, $customer?->city])->filter()->implode(', ') }}</p>
<p><span class="label">Phone:</span> {{ $customer?->phone ?? '' }}</p>
</div>
<div>
<p><span class="label">Travel Dates:</span> {{ $travel ?: '—' }}</p>
<p><span class="label">No. of Pax:</span> {{ $pax }}</p>
<p><span class="label">Booking No.:</span> {{ $booking ? $booking->referenceLabel() : '' }}</p>
</div>
</div>

<div class="section">SERVICES / TRAVEL DETAILS</div>
<table class="service">
<thead><tr><th>S.No.</th><th>Description of Service</th><th>Qty.</th><th>Rate</th><th>Amount</th><th>Remarks</th></tr></thead>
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

<p><b>Amount in Words:</b> {{ CrmFormat::amountInWords($grand) }}</p>

<table class="totals">
<tr><td>Subtotal</td><td class="num">{{ CrmFormat::money($subtotal) }}</td></tr>
<tr><td>Discount</td><td class="num">{{ CrmFormat::money($discount) }}</td></tr>
@if(($gstAmount ?? 0) > 0 || ($gstRate ?? 0) > 0)
<tr><td>Taxable / Invoice Amount</td><td class="num">{{ CrmFormat::money($taxableAmount ?? ($subtotal - $discount)) }}</td></tr>
<tr><td>GST ({{ !empty($gstRuleName) ? $gstRuleName.' ' : '' }}{{ number_format((float) $gstRate, (float) $gstRate == (int) $gstRate ? 0 : 2) }}%)</td><td class="num">{{ CrmFormat::money($gstAmount ?? 0) }}</td></tr>
@endif
<tr class="grand"><td>Grand Total</td><td class="num">{{ CrmFormat::money($grand) }}</td></tr>
</table>

<div class="section">PAYMENT DETAILS</div>
<div class="bank">
<div>
<p><b>Bank:</b> BANDHAN BANK</p>
<p><b>Account Name:</b> PULLANI HOLIDAYS</p>
<p><b>Account No.:</b> 10220011295662</p>
<p><b>IFSC:</b> BDBL0002075</p>
</div>
<div>
<p><b>Payment Mode:</b> {{ !empty($meta['payment_mode']) ? $meta['payment_mode'] : 'RTGS / NEFT / UPI' }}</p>
<p><b>Transaction Ref:</b> {{ !empty($meta['transaction_reference']) ? $meta['transaction_reference'] : '—' }}</p>
<p><b>Booking Payment Received:</b> {{ CrmFormat::money($bookingPaid) }}</p>
</div>
</div>

<div class="section">TERMS &amp; CONDITIONS</div>
<ol class="terms">
@foreach($terms as $term)
<li>{{ $term }}</li>
@endforeach
</ol>

<div class="sign">
<div><b>Customer Signature</b></div>
<div style="text-align:center"><b>For PULLANI HOLIDAYS</b><br><br><br>Authorised Signatory</div>
</div>

<div class="footer">Thank you for choosing Pullani Holidays — www.pullaniholidays.com</div>
</div>
