<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Invoice {{ $invoice->invoice_number }}</title>
@include('partials.favicon')
<style>
*{box-sizing:border-box;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
html,body{-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
body{font:12px/1.45 Arial,sans-serif;color:#1d2938;margin:0;padding:22px;background:#fff}
.sheet{max-width:900px;margin:auto;border:1px solid #cbd5df;padding:24px;background:#fff}
.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #d97706;padding-bottom:13px}
.brand{font-size:21px;font-weight:800;color:#0d2b45;letter-spacing:.3px}
.tag{color:#ef8b2c;font-size:10px;font-weight:bold;letter-spacing:1.3px}
.invoice-title{text-align:right;font-size:24px;font-weight:800;color:#0d2b45}
.small{font-size:11px;color:#536174}
.section{background:#0d2b45 !important;color:#fff !important;font-weight:bold;padding:6px 9px;margin:16px 0 8px;font-size:11px;letter-spacing:.4px;text-transform:uppercase;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:8px 20px}
.grid p{margin:3px 0}
.label{font-weight:bold;color:#536174}
.service{width:100%;border-collapse:collapse;margin-top:4px}
.service th{background:#f3f6fa !important;color:#0d2b45;text-align:left;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important}
.service th,.service td{border:1px solid #cbd5df;padding:7px}
.num{text-align:right;white-space:nowrap}
.totals{width:310px;margin:8px 0 0 auto;border-collapse:collapse}
.totals td{padding:5px 8px;border-bottom:1px solid #e2e8f0}
.grand{font-size:16px;font-weight:bold;background:#fff4e8 !important;color:#0d2b45;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important}
.bank{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.terms{padding-left:18px;margin:5px 0}
.terms li{margin:3px 0}
.sign{display:flex;justify-content:space-between;margin-top:28px;min-height:58px}
.footer{text-align:center;border-top:1px solid #cbd5df;padding-top:9px;margin-top:15px;color:#536174}
.invoice-logo{display:block;width:190px;max-width:100%;height:auto;max-height:70px;object-fit:contain;object-position:left center;margin:0 0 5px 0;flex:0 1 auto}
@media print{
  *{-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
  body{padding:0;margin:0;background:#fff !important}
  .sheet{border:0;padding:8mm;max-width:none;width:100%;overflow:hidden}
  .section{background:#0d2b45 !important;color:#fff !important}
  .service th{background:#f3f6fa !important;color:#0d2b45 !important}
  .grand{background:#fff4e8 !important;color:#0d2b45 !important}
  .top{gap:12px;min-width:0}
  .top>div{min-width:0}
  .invoice-logo{width:175px;max-width:100%;max-height:62px;height:auto;object-fit:contain;object-position:left center}
  @page{size:A4;margin:0}
}
</style>
</head>
<body>
@include('invoices.partials.sheet')
<script>window.onload=()=>window.print()</script>
</body>
</html>
