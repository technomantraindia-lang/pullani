@use('App\Support\CrmFormat')
@php
$customerName = $customer?->full_name ?: 'Valued Customer';
$packageName = $booking?->package_description ?: ($booking?->package?->package_name ?: 'Travel Package');
$ogTitle = "Invoice {$invoice->invoice_number} (PDF) — Pullani Holidays";
$ogDescription = "Customer: {$customerName} | Package: {$packageName} | Total: ".CrmFormat::money($grand)." — Click to view & download Invoice PDF.";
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
html,body{-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
body{font:12px/1.45 Arial,sans-serif;color:#1d2938;margin:0;padding:0 0 32px;background:#eef2f7}
.share-bar{
  position:sticky;
  top:0;
  z-index:20;
  background:#0d2b45;
  color:#fff;
  padding:12px 20px;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  flex-wrap:wrap;
  box-shadow:0 4px 16px rgba(13,43,69,.22);
}
.share-bar-title{display:flex;align-items:center;gap:10px;font-size:14px;font-weight:700}
.pdf-pill{background:#ef8b2c;color:#fff;font-size:10px;font-weight:800;padding:3px 8px;border-radius:99px;letter-spacing:.6px}
.share-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.share-btn{
  display:inline-flex;
  align-items:center;
  gap:7px;
  padding:8px 15px;
  border-radius:9px;
  border:0;
  font-size:13px;
  font-weight:700;
  cursor:pointer;
  text-decoration:none;
}
.share-btn.primary{background:#ef8b2c;color:#fff}
.share-btn.secondary{background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.25)}
.wrap{padding:20px 14px}
.sheet{max-width:900px;margin:auto;border:1px solid #cbd5df;padding:24px;background:#fff;border-radius:8px;box-shadow:0 10px 30px rgba(15,23,42,.08)}
.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #d97706;padding-bottom:13px;gap:12px}
.brand{font-size:21px;font-weight:800;color:#0d2b45;letter-spacing:.3px}
.tag{color:#ef8b2c;font-size:10px;font-weight:bold;letter-spacing:1.3px}
.invoice-title{text-align:right;font-size:24px;font-weight:800;color:#0d2b45}
.small{font-size:11px;color:#536174}
.section{background:#0d2b45 !important;color:#fff !important;font-weight:bold;padding:6px 9px;margin:16px 0 8px;font-size:11px;letter-spacing:.4px;text-transform:uppercase}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:8px 20px}
.grid p{margin:3px 0}
.label{font-weight:bold;color:#536174}
.service{width:100%;border-collapse:collapse;margin-top:4px}
.service th{background:#f3f6fa !important;color:#0d2b45;text-align:left}
.service th,.service td{border:1px solid #cbd5df;padding:7px}
.num{text-align:right;white-space:nowrap}
.totals{width:310px;margin:8px 0 0 auto;border-collapse:collapse}
.totals td{padding:5px 8px;border-bottom:1px solid #e2e8f0}
.grand{font-size:16px;font-weight:bold;background:#fff4e8 !important;color:#0d2b45}
.bank{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.terms{padding-left:18px;margin:5px 0}
.terms li{margin:3px 0}
.sign{display:flex;justify-content:space-between;margin-top:28px;min-height:58px}
.footer{text-align:center;border-top:1px solid #cbd5df;padding-top:9px;margin-top:15px;color:#536174}
.invoice-logo{display:block;width:190px;max-width:100%;height:auto;max-height:70px;object-fit:contain;object-position:left center;margin:0 0 5px 0}
@media(max-width:640px){
  .share-bar{padding:10px 12px;gap:8px}
  .share-bar-title{width:100%;font-size:13px}
  .share-actions{width:100%;display:grid;grid-template-columns:1fr 1fr;gap:8px}
  .share-btn{justify-content:center;padding:9px 10px;font-size:12.5px}
  .wrap{padding:10px 8px}
  .top,.grid,.bank{grid-template-columns:1fr;flex-direction:column}
  .invoice-title{text-align:left;margin-top:8px}
  .totals{width:100%}
  .sheet{padding:14px}
  .service{display:block;overflow-x:auto}
}
@media print{
  body{padding:0;margin:0;background:#fff !important}
  .share-bar{display:none !important}
  .wrap{padding:0}
  .sheet{border:0;border-radius:0;box-shadow:none;padding:8mm;max-width:none;width:100%}
  @page{size:A4;margin:0}
}
</style>
</head>
<body>
<div class="share-bar">
<div class="share-bar-title">
<span class="pdf-pill">PDF</span>
<span>Pullani Holidays &mdash; Invoice {{ $invoice->invoice_number }}</span>
</div>
<div class="share-actions">
<a href="{{ $pdfDownloadUrl }}" class="share-btn primary">Download PDF</a>
<button type="button" class="share-btn secondary" onclick="window.print()">Print</button>
</div>
</div>
<div class="wrap">
@include('invoices.partials.sheet')
</div>
</body>
</html>
