@extends('layouts.app')

@section('title', 'All Accounts Ledger | Pullani Holidays CRM 7')
@section('page-title', 'All Accounts Ledger')

@section('content')
@use('App\Support\CrmFormat')
@php
$totalDebits = collect($rows)->sum('debit');
$totalCredits = collect($rows)->sum('credit');
@endphp

<div class="page-hero">
<div>
<h1>All Accounts Ledger</h1>
<div class="muted">Unified ledger across customer bookings, receipts, vendors &amp; business expenses</div>
</div>
<div class="actions">
<a href="{{ route('accounts-ledger.index') }}" class="btn secondary">Refresh</a>
<a href="{{ route('accounts-ledger.print') }}" target="_blank" rel="noopener" class="btn">Print / Save PDF</a>
</div>
</div>

<div class="stats cols-3">
<div class="stat">
<div class="stat-info">
<span class="muted">Total Transactions</span>
<strong>{{ count($rows) }}</strong>
<span class="stat-sub">Combined accounting entries</span>
</div>
<div class="stat-icon tone-navy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 4 5-6"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Total Debits</span>
<strong>{{ CrmFormat::money($totalDebits) }}</strong>
<span class="stat-sub">Bookings, vendor payments &amp; expenses</span>
</div>
<div class="stat-icon tone-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Total Credits</span>
<strong>{{ CrmFormat::money($totalCredits) }}</strong>
<span class="stat-sub">Customer receipts &amp; vendor purchases</span>
</div>
<div class="stat-icon tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg></div>
</div>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="allAccSearch" placeholder="Search account, name, reference…" oninput="window.filterTableRows('allAccSearch', 'allAccBody')">
</div>
</div>
<span class="count-pill">{{ count($rows) }} {{ Str::plural('entry', count($rows)) }}</span>
</div>

@if(empty($rows))
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 4 5-6"/></svg></div>
<div><b>No account transactions found</b></div>
<div class="muted" style="margin:4px 0 14px">Transactions from bookings, payments, vendors and expenses will appear here.</div>
<a href="{{ route('dashboard') }}" class="btn small">Go to Dashboard</a>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Account</th>
<th>Name</th>
<th>Date</th>
<th>Type</th>
<th>Reference</th>
<th>Description</th>
<th class="right">Debit</th>
<th class="right">Credit</th>
</tr>
</thead>
<tbody id="allAccBody">
@foreach($rows as $r)
<tr data-search="{{ strtolower($r['account_type'].' '.$r['account_name'].' '.$r['transaction_type'].' '.($r['reference'] ?? '').' '.($r['description'] ?? '')) }}">
<td><span class="pill">{{ $r['account_type'] }}</span></td>
<td><b>{{ $r['account_name'] }}</b></td>
<td>{{ CrmFormat::fmtDate($r['transaction_date']) }}</td>
<td>{{ $r['transaction_type'] }}</td>
<td>{{ $r['reference'] ?? '—' }}</td>
<td>{{ $r['description'] ?? '—' }}</td>
<td class="right amt-debit">{{ $r['debit'] ? CrmFormat::money($r['debit']) : '—' }}</td>
<td class="right amt-credit">{{ $r['credit'] ? CrmFormat::money($r['credit']) : '—' }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="allAccBody"></div>
@endif
</div>
@endsection
