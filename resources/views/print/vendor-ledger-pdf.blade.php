@use('App\Support\CrmFormat')
@php
$logoPath = public_path('images/pullani-logo-pdf.jpg');
$logoSrc = file_exists($logoPath)
    ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath))
    : '';
$scopeLabel = $vendor ? $vendor->vendor_name : 'All Vendors Combined';
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Vendor Ledger - {{ $scopeLabel }}</title>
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
      <div class="doc-title">VENDOR LEDGER STATEMENT</div>
      <div class="sub">Generated on {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
    </td>
  </tr>
</table>

<table class="meta-box">
  <tr>
    <td><b>Vendor:</b> {{ $scopeLabel }}</td>
    <td><b>Phone:</b> {{ $vendor?->phone ?: '—' }}</td>
    <td><b>Email:</b> {{ $vendor?->email ?: '—' }}</td>
    <td><b>City:</b> {{ $vendor?->city ?: '—' }}</td>
  </tr>
</table>

<table class="summary-table">
  <tr>
    <td>
      <div class="summary-label">Total Purchases (Credit)</div>
      <div class="summary-val">{{ CrmFormat::money($credit) }}</div>
    </td>
    <td>
      <div class="summary-label">Payments to Vendor (Debit)</div>
      <div class="summary-val green">{{ CrmFormat::money($debit) }}</div>
    </td>
    <td>
      <div class="summary-label">{{ $closing >= 0 ? 'Closing Payable' : 'Advance to Vendor' }}</div>
      <div class="summary-val {{ $closing > 0 ? 'red' : 'green' }}">{{ CrmFormat::money(abs($closing)) }}</div>
    </td>
  </tr>
</table>

<table class="ledger-table">
  <thead>
    <tr>
      <th>Vendor</th>
      <th>Date</th>
      <th>Transaction Type</th>
      <th>Reference</th>
      <th>Description</th>
      <th class="right">Debit</th>
      <th class="right">Credit</th>
      <th class="right">Payable Balance</th>
    </tr>
  </thead>
  <tbody>
    @forelse($rows as $r)
    <tr>
      <td>{{ $r['vendor_name'] }}</td>
      <td>{{ CrmFormat::fmtDate($r['transaction_date']) }}</td>
      <td>{{ $r['transaction_type'] }}</td>
      <td>{{ $r['reference'] }}</td>
      <td>{{ $r['description'] }}</td>
      <td class="right">{{ $r['debit'] ? CrmFormat::money($r['debit']) : '—' }}</td>
      <td class="right">{{ $r['credit'] ? CrmFormat::money($r['credit']) : '—' }}</td>
      <td class="right"><b>{{ CrmFormat::money($r['balance_payable']) }}</b></td>
    </tr>
    @empty
    <tr>
      <td colspan="8" style="text-align:center;padding:12px;">No vendor transactions recorded yet.</td>
    </tr>
    @endforelse
  </tbody>
</table>

<div class="footer">
  We Plan. You Explore. You Make Memories. &bull; Pullani Holidays &bull; Think 5 Star Think Pullani Holidays
</div>
</body>
</html>
