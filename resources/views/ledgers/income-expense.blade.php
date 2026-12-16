@extends('layouts.app')

@section('title', 'Income & Expenses | Pullani Holidays CRM 7')
@section('page-title', 'Income & Expenses')

@section('content')
@use('App\Support\CrmFormat')
@php
$summary = $rows[0] ?? [
    'customer_receipts' => 0,
    'vendor_payments' => 0,
    'business_expenses' => 0,
    'net_cash_movement' => 0,
];
@endphp

<div class="page-hero">
<div>
<h1>Income &amp; Expenses</h1>
<div class="muted">Live cash movement summary from customer receipts, vendor payments &amp; business expenses</div>
</div>
<div class="actions">
<a href="{{ route('income-expense.index') }}" class="btn secondary">Refresh</a>
<a href="{{ route('income-expense.print') }}" target="_blank" rel="noopener" class="btn">Print / Save PDF</a>
</div>
</div>

<div class="stats">
<div class="stat">
<div class="stat-info">
<span class="muted">Customer Receipts</span>
<strong>{{ CrmFormat::money($summary['customer_receipts']) }}</strong>
<span class="stat-sub">Cash inflow from bookings</span>
</div>
<div class="stat-icon tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Vendor Payments</span>
<strong>{{ CrmFormat::money($summary['vendor_payments']) }}</strong>
<span class="stat-sub">Supplier payouts</span>
</div>
<div class="stat-icon tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Business Expenses</span>
<strong>{{ CrmFormat::money($summary['business_expenses']) }}</strong>
<span class="stat-sub">Operational overheads</span>
</div>
<div class="stat-icon tone-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 2v20l3-2 3 2 3-2 3 2 4-2V2z"/><path d="M8 8h8M8 12h8"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Net Cash Movement</span>
<strong>{{ CrmFormat::money($summary['net_cash_movement']) }}</strong>
<span class="stat-sub">Receipts less payouts &amp; expenses</span>
</div>
<div class="stat-icon {{ $summary['net_cash_movement'] >= 0 ? 'tone-teal' : 'tone-red' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg></div>
</div>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left"><b>Cash Flow Summary Table</b></div>
<span class="count-pill">Live Summary</span>
</div>
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Customer receipts</th>
<th>Vendor payments</th>
<th>Business expenses</th>
<th class="right">Net cash movement</th>
</tr>
</thead>
<tbody>
@foreach($rows as $r)
<tr>
<td class="amt-credit"><b>{{ CrmFormat::money($r['customer_receipts']) }}</b></td>
<td class="amt-debit">{{ CrmFormat::money($r['vendor_payments']) }}</td>
<td class="amt-debit">{{ CrmFormat::money($r['business_expenses']) }}</td>
<td class="right"><b>{{ CrmFormat::money($r['net_cash_movement']) }}</b></td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
@endsection
