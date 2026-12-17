@use('App\Support\CrmFormat')
@php
$moneyCols = $moneyCols ?? [];
$dateCols = $dateCols ?? [];
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
@include('partials.favicon')
<style>
*{ -webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;color-adjust:exact !important}
body{font:13px Arial;padding:24px;color:#17283b}
h1{font-size:20px}
table{border-collapse:collapse;width:100%}
th,td{border:1px solid #ddd;padding:8px;text-align:left}
th{background:#f2f5f8 !important}
@media print{button{display:none}}
</style>
</head>
<body>
<h1>PULLANI HOLIDAYS — {{ $title }}</h1>
<p>Generated {{ now()->timezone('Asia/Kolkata')->format('j/n/Y, g:i:s A') }}</p>
<button onclick="window.print()">Print / Save PDF</button>
<table>
<thead>
<tr>
@foreach($cols as $c)
<th>{{ $c[1] }}</th>
@endforeach
</tr>
</thead>
<tbody>
@foreach($rows as $r)
<tr>
@foreach($cols as $c)
@php
$key = $c[0];
$val = $r[$key] ?? '';
if (in_array($key, $moneyCols, true)) {
    $val = CrmFormat::money($val);
} elseif (in_array($key, $dateCols, true)) {
    $val = CrmFormat::fmtDate($val);
}
@endphp
<td>{{ $val }}</td>
@endforeach
</tr>
@endforeach
</tbody>
</table>
</body>
</html>
