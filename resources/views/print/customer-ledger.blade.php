@use('App\Support\CrmFormat')
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Customer Ledger - {{ $customer->full_name }}</title>
@include('partials.favicon')
<style>
*{ -webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
body{font:12px Arial;padding:22px;color:#17283b}
h1{font-size:20px;margin:0 0 6px}
p{margin:4px 0 14px;color:#526174}
.summary{display:flex;gap:24px;margin:16px 0;font-weight:bold}
table{border-collapse:collapse;width:100%;font-size:10px}
th,td{border:1px solid #cbd5df;padding:6px;text-align:left;vertical-align:top}
th{background:#edf1f5 !important}
.right{text-align:right;white-space:nowrap}
.actions{margin:12px 0}
@media print{.actions{display:none}@page{size:A4 landscape;margin:10mm}}
</style>
</head>
<body>
<h1>PULLANI HOLIDAYS — CUSTOMER LEDGER</h1>
<p><b>Customer:</b> {{ $customer->full_name }} &nbsp; <b>Phone:</b> {{ $customer->phone ?: '—' }} &nbsp; <b>Email:</b> {{ $customer->email ?: '—' }}<br><b>Generated:</b> {{ now()->timezone('Asia/Kolkata')->format('j/n/Y, g:i:s A') }}</p>
<div class="summary">
<span>Booking Charges: {{ CrmFormat::money($totalCharges) }}</span>
<span>Payments Received: {{ CrmFormat::money($totalPaid) }}</span>
<span>{{ $balance >= 0 ? 'Balance Due' : 'Advance' }}: {{ CrmFormat::money(abs($balance)) }}</span>
</div>
<div class="actions"><button onclick="window.print()">Print / Save as PDF</button></div>
<table>
<thead>
<tr>
<th>Date</th>
<th>Entry</th>
<th>Booking Ref.</th>
<th>Package / Details</th>
<th>Payment Mode</th>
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
<td class="right">{{ CrmFormat::money($x['running_balance']) }}</td>
</tr>
@empty
<tr><td colspan="10">No transactions found.</td></tr>
@endforelse
</tbody>
</table>
</body>
</html>
