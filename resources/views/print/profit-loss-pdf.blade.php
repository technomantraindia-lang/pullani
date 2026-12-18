@use('App\Support\CrmFormat')
@php
$logoPath = public_path('images/pullani-logo-pdf.jpg');
$logoSrc = file_exists($logoPath)
    ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath))
    : '';
$isCustomer = ($kind ?? 'booking') === 'customer';
$docTitle = $isCustomer ? 'PROFIT & LOSS — CUSTOMER WISE' : 'PROFIT & LOSS — BOOKING ID WISE';
$rows = $isCustomer ? $customerRows : $bookingRows;
$totalBooking = (float) ($summary['total_booking_amount'] ?? 0);
$totalCosts = (float) ($summary['total_vendor_purchase'] ?? 0) + (float) ($summary['total_booking_expense'] ?? 0);
$bookingProfit = (float) ($summary['booking_profit'] ?? 0);
$overallNet = (float) ($summary['overall_net_profit'] ?? 0);
$marginPct = (float) ($summary['margin_pct'] ?? 0);
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $docTitle }}</title>
@include('print.partials.ledger-pdf-styles')
</head>
<body>
<table class="header-table">
  <tr>
    <td>
      @if($logoSrc !== '')
        <img src="{{ $logoSrc }}" alt="Pullani Holidays" class="logo">
      @else
        <div class="doc-title">PULLANI HOLIDAYS</div>
      @endif
      <div class="sub">ISO 9001:2015 CERTIFIED COMPANY &bull; ESTD. 2018 &bull; +91 9960000083 &bull; www.pullaniholidays.com</div>
    </td>
    <td class="title-right">
      <div class="doc-title">{{ $docTitle }}</div>
      <div class="sub">Generated on {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
    </td>
  </tr>
</table>

<table class="meta-box">
  <tr>
    <td><b>Report View:</b> {{ $isCustomer ? 'Customer Wise P&L' : 'Booking ID Wise P&L' }}</td>
    <td><b>Formula:</b> Booking Amount &minus; Vendor Purchase &minus; Expense = Profit / Loss</td>
    <td><b>Unallocated Overheads:</b> {{ CrmFormat::money(($summary['unallocated_vendor_purchases'] ?? 0) + ($summary['unallocated_expenses'] ?? 0)) }}</td>
    <td><b>Overall Net Profit:</b> {{ CrmFormat::money($overallNet) }}</td>
  </tr>
</table>

<table class="summary-table">
  <tr>
    <td>
      <div class="summary-label">Total Booking Amount</div>
      <div class="summary-val">{{ CrmFormat::money($totalBooking) }}</div>
    </td>
    <td>
      <div class="summary-label">Vendor Purchase + Booking Expenses</div>
      <div class="summary-val red">{{ CrmFormat::money($totalCosts) }}</div>
    </td>
    <td>
      <div class="summary-label">Booking Profit / Loss ({{ $marginPct }}%)</div>
      <div class="summary-val {{ $bookingProfit >= 0 ? 'green' : 'red' }}">{{ CrmFormat::money($bookingProfit) }}</div>
    </td>
  </tr>
</table>

<table class="ledger-table">
  <thead>
    <tr>
      @if($isCustomer)
        <th>Customer Name</th>
        <th>Phone</th>
        <th class="right">Bookings</th>
        <th class="right">Booking Amount</th>
        <th class="right">Vendor Purchase</th>
        <th class="right">Booking Expense</th>
        <th class="right">Profit / Loss</th>
        <th class="right">Margin</th>
      @else
        <th>Booking ID</th>
        <th>Date</th>
        <th>Customer</th>
        <th>Package / Tour</th>
        <th>Status</th>
        <th class="right">Booking Amount</th>
        <th class="right">Vendor Purchase</th>
        <th class="right">Booking Expense</th>
        <th class="right">Profit / Loss</th>
        <th class="right">Margin</th>
      @endif
    </tr>
  </thead>
  <tbody>
    @forelse($rows as $r)
    <tr>
      @if($isCustomer)
        <td><b>{{ $r['customer_name'] }}</b></td>
        <td>{{ $r['phone'] }}</td>
        <td class="right">{{ $r['bookings_count'] }}</td>
        <td class="right">{{ CrmFormat::money($r['booking_amount']) }}</td>
        <td class="right">{{ CrmFormat::money($r['vendor_purchase']) }}</td>
        <td class="right">{{ CrmFormat::money($r['booking_expense']) }}</td>
        <td class="right"><b style="color:{{ $r['profit'] >= 0 ? '#047857' : '#b91c1c' }}">{{ CrmFormat::money($r['profit']) }}</b></td>
        <td class="right">{{ $r['margin_pct'] }}%</td>
      @else
        <td><b>{{ $r['booking_ref'] }}</b></td>
        <td>{{ CrmFormat::fmtDate($r['booking_date']) }}</td>
        <td>{{ $r['customer_name'] }}</td>
        <td>{{ $r['package_name'] }} ({{ $r['tour_type'] }})</td>
        <td>{{ $r['booking_status'] }}</td>
        <td class="right">{{ CrmFormat::money($r['booking_amount']) }}</td>
        <td class="right">{{ CrmFormat::money($r['vendor_purchase']) }}</td>
        <td class="right">{{ CrmFormat::money($r['booking_expense']) }}</td>
        <td class="right"><b style="color:{{ $r['profit'] >= 0 ? '#047857' : '#b91c1c' }}">{{ CrmFormat::money($r['profit']) }}</b></td>
        <td class="right">{{ $r['margin_pct'] }}%</td>
      @endif
    </tr>
    @empty
    <tr>
      <td colspan="{{ $isCustomer ? 8 : 10 }}" style="text-align:center;padding:12px;">No records found for Profit &amp; Loss report.</td>
    </tr>
    @endforelse
  </tbody>
</table>

<div class="footer">
  We Plan. You Explore. You Make Memories. &bull; Pullani Holidays &bull; Think 5 Star Think Pullani Holidays
</div>
</body>
</html>
