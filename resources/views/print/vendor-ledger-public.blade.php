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
<style>
*{box-sizing:border-box;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
body{font:12px/1.45 Arial,sans-serif;color:#17283b;margin:0;padding:0 0 32px;background:#eef2f7}
.share-bar{position:sticky;top:0;z-index:20;background:#0d2b45;color:#fff;padding:12px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;box-shadow:0 4px 16px rgba(13,43,69,.22)}
.share-bar-title{display:flex;align-items:center;gap:10px;font-size:14px;font-weight:700}
.pdf-pill{background:#ef8b2c;color:#fff;font-size:10px;font-weight:800;padding:3px 8px;border-radius:99px;letter-spacing:.6px}
.share-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.share-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 15px;border-radius:9px;border:0;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none}
.share-btn.primary{background:#ef8b2c;color:#fff}
.share-btn.secondary{background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.25)}
.wrap{padding:20px 14px}
.sheet{max-width:1050px;margin:auto;border:1px solid #cbd5df;padding:24px;background:#fff;border-radius:10px;box-shadow:0 10px 30px rgba(15,23,42,.08)}
.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #d97706;padding-bottom:12px;margin-bottom:14px;gap:12px;flex-wrap:wrap}
.logo{height:48px;width:auto;display:block;margin-bottom:4px}
.sub{font-size:11px;color:#526174}
.meta{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;background:#f8fafc;border:1px solid #dbe3ed;border-radius:8px;padding:10px 12px;margin-bottom:14px}
.cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:14px}
.card{border:1px solid #dbe3ed;border-radius:8px;padding:10px 12px;background:#fff}
.card small{display:block;font-size:10px;text-transform:uppercase;color:#64748b;font-weight:700}
.card strong{font-size:16px;color:#0b2d52}
table{border-collapse:collapse;width:100%;font-size:11px}
th,td{border:1px solid #cbd5df;padding:7px 8px;text-align:left;vertical-align:top}
th{background:#0b2d52;color:#fff}
tr:nth-child(even) td{background:#f8fafc}
.right{text-align:right;white-space:nowrap}
@media (max-width:720px){.meta,.cards{grid-template-columns:1fr}.sheet{padding:14px}}
@media print{body{background:#fff;padding:0}.share-bar{display:none}.wrap{padding:0}.sheet{box-shadow:none;border-radius:0;max-width:none}}
</style>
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
      <div style="text-align:right">
        <div style="font-size:18px;font-weight:800;color:#0b2d52">VENDOR LEDGER STATEMENT</div>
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
</div>
</body>
</html>
