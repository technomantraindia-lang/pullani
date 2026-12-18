<style>
*{box-sizing:border-box;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
html,body{max-width:100%;overflow-x:hidden}
body{font:12.5px/1.45 Arial,sans-serif;color:#17283b;margin:0;padding:0 0 32px;background:#eef2f7}
.share-bar{position:sticky;top:0;z-index:20;background:#0d2b45;color:#fff;padding:12px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;box-shadow:0 4px 16px rgba(13,43,69,.22)}
.share-bar-title{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;flex-wrap:wrap;min-width:0}
.pdf-pill{background:#ef8b2c;color:#fff;font-size:10px;font-weight:800;padding:3px 8px;border-radius:99px;letter-spacing:.6px;white-space:nowrap}
.share-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.share-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:8px 15px;border-radius:9px;border:0;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;white-space:nowrap}
.share-btn.primary{background:#ef8b2c;color:#fff}
.share-btn.secondary{background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.25)}
.wrap{padding:20px 14px}
.sheet{max-width:1050px;margin:auto;border:1px solid #cbd5df;padding:24px;background:#fff;border-radius:10px;box-shadow:0 10px 30px rgba(15,23,42,.08);overflow:hidden}
.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #d97706;padding-bottom:12px;margin-bottom:14px;gap:12px;flex-wrap:wrap}
.top-right{text-align:right}
.doc-heading{font-size:18px;font-weight:800;color:#0b2d52;line-height:1.25}
.logo{height:48px;max-width:100%;width:auto;display:block;margin-bottom:4px;object-fit:contain;object-position:left center}
.sub{font-size:11px;color:#526174;word-break:break-word}
.meta{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;background:#f8fafc;border:1px solid #dbe3ed;border-radius:8px;padding:10px 12px;margin-bottom:14px}
.meta > div{word-break:break-word}
.cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:14px}
.card{border:1px solid #dbe3ed;border-radius:8px;padding:10px 12px;background:#fff}
.card small{display:block;font-size:10px;text-transform:uppercase;color:#64748b;font-weight:700;margin-bottom:2px}
.card strong{font-size:16px;color:#0b2d52;font-variant-numeric:tabular-nums}
.table-scroll{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
table{border-collapse:collapse;width:100%;font-size:11px}
th,td{border:1px solid #cbd5df;padding:7px 8px;text-align:left;vertical-align:top}
th{background:#0b2d52;color:#fff;white-space:nowrap}
tr:nth-child(even) td{background:#f8fafc}
.right{text-align:right;white-space:nowrap}
.tx-mobile-list{display:none;flex-direction:column;gap:10px}
.tx-card{border:1px solid #dbe3ed;border-radius:10px;padding:12px;background:#f8fafc}
.tx-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:6px;padding-bottom:6px;border-bottom:1px solid #e2e8f0}
.tx-card-date{font-size:11px;color:#64748b;font-weight:600}
.tx-card-title{font-size:13px;font-weight:700;color:#0b2d52;margin-top:2px}
.tx-card-bal{text-align:right;flex-shrink:0}
.tx-card-bal small{display:block;font-size:9.5px;text-transform:uppercase;color:#64748b;font-weight:700}
.tx-card-bal b{font-size:13.5px;color:#0b2d52}
.tx-card-desc{font-size:12px;color:#334155;margin-bottom:8px;word-break:break-word}
.tx-card-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px 10px;font-size:11.5px;color:#475569}
.tx-card-grid span b{color:#17283b}
.tx-amt-row{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:8px;padding-top:8px;border-top:1px dashed #cbd5df;font-size:12px;font-weight:700}
.tx-debit{color:#b91c1c}
.tx-credit{color:#047857}
@media (max-width:720px){
  .share-bar{padding:10px 12px;gap:8px}
  .share-bar-title{width:100%;font-size:13px}
  .share-actions{width:100%;display:grid;grid-template-columns:1fr 1fr;gap:8px}
  .share-btn{padding:9px 10px;font-size:12.5px}
  .wrap{padding:10px 8px}
  .sheet{padding:14px 12px;border-radius:8px}
  .top{flex-direction:column;gap:8px;margin-bottom:12px}
  .top-right{text-align:left}
  .doc-heading{font-size:15.5px}
  .logo{height:40px}
  .meta{grid-template-columns:1fr 1fr;gap:8px;padding:10px}
  .cards{grid-template-columns:1fr;gap:8px}
  .card{display:flex;justify-content:space-between;align-items:center;padding:10px 12px}
  .card small{margin-bottom:0;font-size:10.5px}
  .card strong{font-size:15px}
  .table-scroll{display:none}
  .tx-mobile-list{display:flex}
}
@media (max-width:420px){
  .meta{grid-template-columns:1fr}
  .tx-card-grid{grid-template-columns:1fr}
}
@media print{
  body{background:#fff;padding:0}
  .share-bar,.tx-mobile-list{display:none !important}
  .table-scroll{display:block !important;overflow:visible !important}
  .wrap{padding:0}
  .sheet{box-shadow:none;border-radius:0;max-width:none;border:0}
}
</style>
