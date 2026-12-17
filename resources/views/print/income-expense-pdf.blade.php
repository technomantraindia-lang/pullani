@use('App\Support\CrmFormat')
@php
$logoPath = public_path('images/pullani-logo-pdf.jpg');
$logoSrc = file_exists($logoPath)
    ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath))
    : '';
$inflow = (float) ($summary['customer_receipts'] ?? 0);
$vendOut = (float) ($summary['vendor_payments'] ?? 0);
$expOut = (float) ($summary['business_expenses'] ?? 0);
$net = (float) ($summary['net_cash_movement'] ?? 0);
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Income &amp; Expenses Report</title>
@include('print.partials.ledger-pdf-styles')
<style>
.summary-table.cols-4 td { width: 25%; }
.amt-in { color: #047857; font-weight: bold; }
.amt-out { color: #b91c1c; font-weight: bold; }
</style>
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
      <div class="doc-title">INCOME &amp; EXPENSES STATEMENT</div>
      <div class="sub">Generated on {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
    </td>
  </tr>
</table>

<table class="meta-box">
  <tr>
    <td><b>Customer Receipts:</b> {{ $counts['receipt'] ?? 0 }} entries</td>
    <td><b>Vendor Payouts:</b> {{ $counts['vendor_payment'] ?? 0 }} entries</td>
    <td><b>Business Expenses:</b> {{ $counts['expense'] ?? 0 }} entries</td>
    <td><b>Total Transactions:</b> {{ count($movements) }}</td>
  </tr>
</table>

<table class="summary-table cols-4">
  <tr>
    <td>
      <div class="summary-label">Customer Receipts (In)</div>
      <div class="summary-val green">{{ CrmFormat::money($inflow) }}</div>
    </td>
    <td>
      <div class="summary-label">Vendor Payouts (Out)</div>
      <div class="summary-val red">{{ CrmFormat::money($vendOut) }}</div>
    </td>
    <td>
      <div class="summary-label">Business Expenses (Out)</div>
      <div class="summary-val red">{{ CrmFormat::money($expOut) }}</div>
    </td>
    <td>
      <div class="summary-label">Net Cash Movement</div>
      <div class="summary-val {{ $net >= 0 ? 'green' : 'red' }}">{{ CrmFormat::money($net) }}</div>
    </td>
  </tr>
</table>

<table class="ledger-table">
  <thead>
    <tr>
      <th>Date</th>
      <th>Type</th>
      <th>Party / Category</th>
      <th>Details</th>
      <th>Mode</th>
      <th>Reference</th>
      <th class="right">Amount</th>
    </tr>
  </thead>
  <tbody>
    @forelse($movements as $m)
    <tr>
      <td>{{ CrmFormat::fmtDate($m['date']) }}</td>
      <td>{{ $m['kind_label'] }}</td>
      <td><b>{{ $m['party'] }}</b></td>
      <td>{{ $m['details'] }}</td>
      <td>{{ $m['mode'] }}</td>
      <td>{{ $m['reference'] }}</td>
      <td class="right {{ $m['sign'] === '+' ? 'amt-in' : 'amt-out' }}">{{ $m['sign'] }}{{ CrmFormat::money($m['amount']) }}</td>
    </tr>
    @empty
    <tr>
      <td colspan="7" style="text-align:center;padding:12px;">No income or expense transactions recorded yet.</td>
    </tr>
    @endforelse
  </tbody>
</table>

<div class="footer">
  We Plan. You Explore. You Make Memories. &bull; Pullani Holidays &bull; Think 5 Star Think Pullani Holidays
</div>
</body>
</html>
