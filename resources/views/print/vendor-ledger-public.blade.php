@use('App\Support\CrmFormat')
@php
$ogTitle = "Vendor Ledger — {$vendor->vendor_name} (PDF) — Pullani Holidays";
$closingLabel = $closing >= 0 ? 'Closing Payable' : 'Advance';
$ogDescription = "Purchases: ".CrmFormat::money($credit)." | Payments: ".CrmFormat::money($debit)." | {$closingLabel}: ".CrmFormat::money(abs($closing))." — Click to view & download Vendor Ledger PDF.";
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
    <span class="pdf-pill">VENDOR LEDGER PDF</span>
    <span>{{ $vendor->vendor_name }}</span>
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
        <div class="doc-heading">VENDOR LEDGER STATEMENT</div>
        <div class="sub">Generated on {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
      </div>
    </div>

    <div class="meta">
      <div><b>Vendor:</b> {{ $vendor->vendor_name }}</div>
      <div><b>Phone:</b> {{ $vendor->phone ?: '—' }}</div>
      <div><b>Email:</b> {{ $vendor->email ?: '—' }}</div>
      <div><b>City:</b> {{ $vendor->city ?: '—' }}</div>
    </div>

    <div class="cards">
      <div class="card"><small>Total Purchases (Credit)</small><strong>{{ CrmFormat::money($credit) }}</strong></div>
      <div class="card"><small>Payments to Vendor (Debit)</small><strong style="color:#047857">{{ CrmFormat::money($debit) }}</strong></div>
      <div class="card"><small>{{ $closing >= 0 ? 'Closing Payable' : 'Advance to Vendor' }}</small><strong style="color:{{ $closing > 0 ? '#b91c1c' : '#047857' }}">{{ CrmFormat::money(abs($closing)) }}</strong></div>
    </div>

    <div class="table-scroll">
      <table>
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
          <tr><td colspan="8" style="text-align:center;padding:12px;">No vendor transactions recorded yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="tx-mobile-list">
      @forelse($rows as $r)
      <div class="tx-card">
        <div class="tx-card-top">
          <div>
            <div class="tx-card-date">{{ CrmFormat::fmtDate($r['transaction_date']) }} &bull; {{ $r['vendor_name'] }}</div>
            <div class="tx-card-title">{{ $r['transaction_type'] }}</div>
          </div>
          <div class="tx-card-bal">
            <small>Payable</small>
            <b>{{ CrmFormat::money($r['balance_payable']) }}</b>
          </div>
        </div>
        @if(!empty($r['description']) && $r['description'] !== '—')
        <div class="tx-card-desc">{{ $r['description'] }}</div>
        @endif
        <div class="tx-card-grid">
          <span><b>Reference:</b> {{ $r['reference'] ?: '—' }}</span>
        </div>
        <div class="tx-amt-row">
          @if(!empty($r['debit']))
            <span class="tx-credit">Paid (Debit): {{ CrmFormat::money($r['debit']) }}</span>
          @endif
          @if(!empty($r['credit']))
            <span class="tx-debit">Purchase (Credit): {{ CrmFormat::money($r['credit']) }}</span>
          @endif
        </div>
      </div>
      @empty
      <div class="tx-card" style="text-align:center;color:#64748b">No vendor transactions recorded yet.</div>
      @endforelse
    </div>
  </div>
</div>
</body>
</html>
