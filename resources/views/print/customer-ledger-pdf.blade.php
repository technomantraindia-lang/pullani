@use('App\Support\CrmFormat')
@php
$logoPath = public_path('images/pullani-logo-pdf.jpg');
$logoSrc = file_exists($logoPath)
    ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath))
    : '';
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Customer Ledger - {{ $customer->full_name }}</title>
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
      <div class="doc-title">CUSTOMER LEDGER STATEMENT</div>
      <div class="sub">Generated on {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
    </td>
  </tr>
</table>

<table class="meta-box">
  <tr>
    <td><b>Customer:</b> {{ $customer->full_name }}</td>
    <td><b>Phone:</b> {{ $customer->phone ?: '—' }}</td>
    <td><b>Email:</b> {{ $customer->email ?: '—' }}</td>
    <td><b>City:</b> {{ $customer->city ?: '—' }}</td>
  </tr>
</table>

<table class="summary-table">
  <tr>
    <td>
      <div class="summary-label">Total Booking Charges</div>
      <div class="summary-val">{{ CrmFormat::money($totalCharges) }}</div>
    </td>
    <td>
      <div class="summary-label">Payments Received</div>
      <div class="summary-val green">{{ CrmFormat::money($totalPaid) }}</div>
    </td>
    <td>
      <div class="summary-label">{{ $balance >= 0 ? 'Balance Due' : 'Advance Balance' }}</div>
      <div class="summary-val {{ $balance > 0 ? 'red' : 'green' }}">{{ CrmFormat::money(abs($balance)) }}</div>
    </td>
  </tr>
</table>

<table class="ledger-table">
  <thead>
    <tr>
      <th>Date</th>
      <th>Entry</th>
      <th>Booking Ref.</th>
      <th>Package / Details</th>
      <th>Mode</th>
      <th>Transaction Ref.</th>
      <th>Notes</th>
      <th class="right">Debit</th>
      <th class="right">Credit</th>
      <th class="right">Running Balance</th>
    </tr>
  </thead>
  <tbody>
    @forelse($entries as $x)
    <tr>
      <td>{{ CrmFormat::fmtDate($x['date']) }}</td>
      <td>{{ $x['entry'] }}</td>
      <td>{{ $x['booking'] }}</td>
      <td>{{ $x['details'] }}</td>
      <td>{{ $x['mode'] }}</td>
      <td>{{ $x['reference'] }}</td>
      <td>{{ $x['notes'] }}</td>
      <td class="right">{{ $x['debit'] ? CrmFormat::money($x['debit']) : '—' }}</td>
      <td class="right">{{ $x['credit'] ? CrmFormat::money($x['credit']) : '—' }}</td>
      <td class="right"><b>{{ CrmFormat::money($x['running_balance']) }}</b></td>
    </tr>
    @empty
    <tr>
      <td colspan="10" style="text-align:center;padding:12px;">No transactions recorded for this customer yet.</td>
    </tr>
    @endforelse
  </tbody>
</table>

<div class="footer">
  We Plan. You Explore. You Make Memories. &bull; Pullani Holidays &bull; Think 5 Star Think Pullani Holidays
</div>
</body>
</html>
