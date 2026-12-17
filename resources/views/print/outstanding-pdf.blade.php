@use('App\Support\CrmFormat')
@php
$logoPath = public_path('images/pullani-logo-pdf.jpg');
$logoSrc = file_exists($logoPath)
    ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath))
    : '';
$isVendor = ($kind ?? 'customer') === 'vendor';
$docTitle = $isVendor ? 'VENDOR OUTSTANDING REPORT' : 'CUSTOMER OUTSTANDING REPORT';
$totalDebitLabel = $isVendor ? 'Total Vendor Purchases' : 'Total Customer Bookings';
$totalPaidLabel = $isVendor ? 'Payments to Vendors' : 'Payments Received';
$totalOutLabel = $isVendor ? 'Total Vendor Payable' : 'Total Customer Receivable';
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
    <td><b>Report Scope:</b> {{ $isVendor ? 'All Vendor Payables' : 'All Customer Receivables' }}</td>
    <td><b>Total Accounts:</b> {{ count($rows) }}</td>
    <td><b>Accounts With Due:</b> {{ $dueCount }}</td>
    <td><b>Currency:</b> INR (&#8377;)</td>
  </tr>
</table>

<table class="summary-table">
  <tr>
    <td>
      <div class="summary-label">{{ $totalDebitLabel }}</div>
      <div class="summary-val">{{ CrmFormat::money($totalGross) }}</div>
    </td>
    <td>
      <div class="summary-label">{{ $totalPaidLabel }}</div>
      <div class="summary-val green">{{ CrmFormat::money($totalPaid) }}</div>
    </td>
    <td>
      <div class="summary-label">{{ $totalOutLabel }}</div>
      <div class="summary-val {{ $totalOutstanding > 0 ? 'red' : 'green' }}">{{ CrmFormat::money($totalOutstanding) }}</div>
    </td>
  </tr>
</table>

<table class="ledger-table">
  <thead>
    <tr>
      @if($isVendor)
        <th>Vendor Name</th>
        <th>Phone</th>
        <th class="right">Purchases</th>
        <th class="right">Payments</th>
        <th class="right">Payable Balance</th>
        <th>Status</th>
      @else
        <th>Customer Name</th>
        <th>Phone</th>
        <th class="right">Bookings Value</th>
        <th class="right">Payments Received</th>
        <th class="right">Outstanding</th>
        <th>Status</th>
      @endif
    </tr>
  </thead>
  <tbody>
    @forelse($rows as $r)
    @php
      $bal = (float) ($r['outstanding_balance'] ?? 0);
      $statusText = $isVendor
          ? ($bal > 0 ? 'Payable Due' : ($bal < 0 ? 'Advance' : 'Settled'))
          : ($r['account_status'] ?? ($bal > 0 ? 'Balance Due' : 'Settled'));
    @endphp
    <tr>
      @if($isVendor)
        <td><b>{{ $r['vendor_name'] }}</b></td>
        <td>{{ $r['phone'] ?: '—' }}</td>
        <td class="right">{{ CrmFormat::money($r['total_purchases']) }}</td>
        <td class="right">{{ CrmFormat::money($r['total_payments']) }}</td>
        <td class="right"><b>{{ CrmFormat::money($bal) }}</b></td>
        <td>{{ $statusText }}</td>
      @else
        <td><b>{{ $r['customer_name'] }}</b></td>
        <td>{{ $r['phone'] ?: '—' }}</td>
        <td class="right">{{ CrmFormat::money($r['total_bookings']) }}</td>
        <td class="right">{{ CrmFormat::money($r['total_payments']) }}</td>
        <td class="right"><b>{{ CrmFormat::money($bal) }}</b></td>
        <td>{{ $statusText }}</td>
      @endif
    </tr>
    @empty
    <tr>
      <td colspan="6" style="text-align:center;padding:12px;">No {{ $isVendor ? 'vendor' : 'customer' }} records found.</td>
    </tr>
    @endforelse
  </tbody>
</table>

<div class="footer">
  We Plan. You Explore. You Make Memories. &bull; Pullani Holidays &bull; Think 5 Star Think Pullani Holidays
</div>
</body>
</html>
