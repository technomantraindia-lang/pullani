@use('App\Support\CrmFormat')
@php
$ogTitle = "Customer Ledger — {$customer->full_name} (PDF) — Pullani Holidays";
$balanceLabel = $balance >= 0 ? 'Balance Due' : 'Advance';
$ogDescription = "Booking Charges: ".CrmFormat::money($totalCharges)." | Paid: ".CrmFormat::money($totalPaid)." | {$balanceLabel}: ".CrmFormat::money(abs($balance))." — Click to view & download Customer Ledger PDF.";
$ogImage = asset('images/pullani-logo-pdf.jpg');
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $ogTitle }}</title>
@include('partials.favicon')
<meta name="description" content="{{ $ogDescription }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Pullani Holidays">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:url" content="{{ url()->full() }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">
@include('print.partials.ledger-public-styles')
</head>
<body>
<div class="share-bar">
  <div class="share-bar-title">
    <span>PULLANI HOLIDAYS</span>
    <span class="pdf-pill">CUSTOMER LEDGER PDF</span>
    <span>{{ $customer->full_name }}</span>
  </div>
  <div class="share-actions">
    <a href="{{ $pdfDownloadUrl }}" class="share-btn primary">Download PDF</a>
    <button type="button" onclick="window.print()" class="share-btn secondary">Print</button>
  </div>
</div>

<div class="wrap">
  <div class="sheet">
    <div class="top">
      <div>
        <img src="{{ asset('images/pullani-logo-pdf.jpg') }}" alt="Pullani Holidays" class="logo">
        <div class="sub">ISO 9001:2015 CERTIFIED COMPANY &bull; ESTD. 2018 &bull; +91 9960000083 &bull; www.pullaniholidays.com</div>
      </div>
      <div class="top-right">
        <div class="doc-heading">CUSTOMER LEDGER STATEMENT</div>
        <div class="sub">Generated on {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
      </div>
    </div>

    <div class="meta">
      <div><b>Customer:</b> {{ $customer->full_name }}</div>
      <div><b>Phone:</b> {{ $customer->phone ?: '—' }}</div>
      <div><b>Email:</b> {{ $customer->email ?: '—' }}</div>
      <div><b>City:</b> {{ $customer->city ?: '—' }}</div>
    </div>

    <div class="cards">
      <div class="card"><small>Total Booking Charges</small><strong>{{ CrmFormat::money($totalCharges) }}</strong></div>
      <div class="card"><small>Payments Received</small><strong style="color:#047857">{{ CrmFormat::money($totalPaid) }}</strong></div>
      <div class="card"><small>{{ $balance >= 0 ? 'Balance Due' : 'Advance Balance' }}</small><strong style="color:{{ $balance > 0 ? '#b91c1c' : '#047857' }}">{{ CrmFormat::money(abs($balance)) }}</strong></div>
    </div>

    <div class="table-scroll">
      <table>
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
          <tr><td colspan="10" style="text-align:center;padding:12px;">No transactions recorded yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="tx-mobile-list">
      @forelse($entries as $x)
      <div class="tx-card">
        <div class="tx-card-top">
          <div>
            <div class="tx-card-date">{{ CrmFormat::fmtDate($x['date']) }} &bull; {{ $x['booking'] }}</div>
            <div class="tx-card-title">{{ $x['entry'] }}</div>
          </div>
          <div class="tx-card-bal">
            <small>Balance</small>
            <b>{{ CrmFormat::money($x['running_balance']) }}</b>
          </div>
        </div>
        @if(!empty($x['details']))
        <div class="tx-card-desc">{{ $x['details'] }}</div>
        @endif
        <div class="tx-card-grid">
          <span><b>Mode:</b> {{ $x['mode'] ?: '—' }}</span>
          <span><b>Ref:</b> {{ $x['reference'] ?: '—' }}</span>
          @if(!empty($x['notes']))
          <span style="grid-column:1 / -1"><b>Notes:</b> {{ $x['notes'] }}</span>
          @endif
        </div>
        <div class="tx-amt-row">
          @if(!empty($x['debit']))
            <span class="tx-debit">Charge (Debit): {{ CrmFormat::money($x['debit']) }}</span>
          @endif
          @if(!empty($x['credit']))
            <span class="tx-credit">Paid (Credit): {{ CrmFormat::money($x['credit']) }}</span>
          @endif
        </div>
      </div>
      @empty
      <div class="tx-card" style="text-align:center;color:#64748b">No transactions recorded yet.</div>
      @endforelse
    </div>
  </div>
</div>
</body>
</html>
