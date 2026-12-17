@extends('layouts.app')

@section('title', 'Outstanding Reports | Pullani Holidays CRM 7')
@section('page-title', 'Outstanding Reports')

@section('content')
@use('App\Support\CrmFormat')
@php
$custReceivable = collect($customerRows)->sum('outstanding_balance');
$custDueCount = collect($customerRows)->where('outstanding_balance', '>', 0)->count();
$vendPayable = collect($vendorRows)->sum('outstanding_balance');
$vendDueCount = collect($vendorRows)->where('outstanding_balance', '>', 0)->count();
$activeTab = request()->query('tab') === 'vendor' ? 'vendor' : 'customer';
@endphp

<div class="page-hero">
<div>
<h1>Outstanding Reports</h1>
<div class="muted">Customer receivables and vendor payables summary</div>
</div>
<div class="actions">
<a href="{{ route('outstanding.index', ['tab' => $activeTab]) }}" id="outstandingRefreshBtn" class="btn secondary">Refresh</a>
<a href="{{ route('outstanding.pdf', ['kind' => $activeTab]) }}" id="outstandingHeroPdfBtn" class="btn">{{ $activeTab === 'vendor' ? 'Download Vendor PDF' : 'Download Customer PDF' }}</a>
</div>
</div>

<div class="stats">
<div class="stat">
<div class="stat-info">
<span class="muted">Customer Receivable</span>
<strong>{{ CrmFormat::money($custReceivable) }}</strong>
<span class="stat-sub">{{ $custDueCount }} {{ Str::plural('customer', $custDueCount) }} with balance due</span>
</div>
<div class="stat-icon tone-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Customer Accounts</span>
<strong>{{ count($customerRows) }}</strong>
<span class="stat-sub">Tracked customer balances</span>
</div>
<div class="stat-icon tone-teal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Vendor Payable</span>
<strong>{{ CrmFormat::money($vendPayable) }}</strong>
<span class="stat-sub">{{ $vendDueCount }} {{ Str::plural('vendor', $vendDueCount) }} with payable</span>
</div>
<div class="stat-icon tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Vendor Accounts</span>
<strong>{{ count($vendorRows) }}</strong>
<span class="stat-sub">Tracked supplier accounts</span>
</div>
<div class="stat-icon tone-navy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
</div>
</div>

<div class="data-card">
<div class="filter-tabs" role="tablist" aria-label="Outstanding report type">
<button type="button" role="tab" aria-selected="{{ $activeTab === 'customer' ? 'true' : 'false' }}" class="filter-tab {{ $activeTab === 'customer' ? 'active' : '' }}" data-outstanding-tab="customer" onclick="window.switchOutstandingTab('customer')">
Customer Outstanding <span class="tab-cnt">{{ count($customerRows) }}</span>
</button>
<button type="button" role="tab" aria-selected="{{ $activeTab === 'vendor' ? 'true' : 'false' }}" class="filter-tab {{ $activeTab === 'vendor' ? 'active' : '' }}" data-outstanding-tab="vendor" onclick="window.switchOutstandingTab('vendor')">
Vendor Outstanding <span class="tab-cnt">{{ count($vendorRows) }}</span>
</button>
</div>

<div id="custOutstandingPane" class="{{ $activeTab === 'vendor' ? 'hidden' : '' }}">
<div class="data-toolbar">
<div class="data-toolbar-left">
<b>Customer Outstanding</b>
<div class="search-wrap" style="max-width:280px">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="custOutSearch" placeholder="Search customer…" oninput="window.filterTableRows('custOutSearch', 'custOutBody')">
</div>
</div>
<div class="actions">
<span class="count-pill">{{ count($customerRows) }} {{ Str::plural('customer', count($customerRows)) }}</span>
<a href="{{ route('outstanding.pdf', ['kind' => 'customer']) }}" class="btn secondary small">Download Customer PDF</a>
</div>
</div>
@if(empty($customerRows))
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
<div><b>No customer receivables yet</b></div>
<div class="muted" style="margin:4px 0 14px">Customer bookings and payments will automatically populate outstanding balances here.</div>
<a href="{{ route('bookings.index') }}" class="btn small">Go to Bookings</a>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Customer</th>
<th>Phone</th>
<th class="right">Bookings</th>
<th class="right">Payments</th>
<th class="right">Outstanding</th>
<th>Status</th>
</tr>
</thead>
<tbody id="custOutBody">
@foreach($customerRows as $r)
<tr data-search="{{ strtolower($r['customer_name'].' '.$r['phone'].' '.$r['account_status']) }}">
<td><b>{{ $r['customer_name'] }}</b></td>
<td>{{ $r['phone'] }}</td>
<td class="right">{{ CrmFormat::money($r['total_bookings']) }}</td>
<td class="right amt-credit">{{ CrmFormat::money($r['total_payments']) }}</td>
<td class="right"><b>{{ CrmFormat::money($r['outstanding_balance']) }}</b></td>
<td><span class="pill {{ $r['account_status'] === 'Due' ? 's-due' : 's-settled' }}">{{ $r['account_status'] }}</span></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="custOutBody"></div>
@endif
</div>

<div id="vendOutstandingPane" class="{{ $activeTab === 'vendor' ? '' : 'hidden' }}">
<div class="data-toolbar">
<div class="data-toolbar-left">
<b>Vendor Outstanding</b>
<div class="search-wrap" style="max-width:280px">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="vendOutSearch" placeholder="Search vendor…" oninput="window.filterTableRows('vendOutSearch', 'vendOutBody')">
</div>
</div>
<div class="actions">
<span class="count-pill">{{ count($vendorRows) }} {{ Str::plural('vendor', count($vendorRows)) }}</span>
<a href="{{ route('outstanding.pdf', ['kind' => 'vendor']) }}" class="btn secondary small">Download Vendor PDF</a>
</div>
</div>
@if(empty($vendorRows))
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg></div>
<div><b>No vendor payables yet</b></div>
<div class="muted" style="margin:4px 0 14px">Add vendors and vendor transactions to monitor supplier balances here.</div>
<a href="{{ route('vendor-transactions.index') }}" class="btn small">Go to Vendor Transactions</a>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Vendor</th>
<th>Phone</th>
<th class="right">Purchases</th>
<th class="right">Payments</th>
<th class="right">Payable</th>
</tr>
</thead>
<tbody id="vendOutBody">
@foreach($vendorRows as $r)
<tr data-search="{{ strtolower($r['vendor_name'].' '.$r['phone']) }}">
<td><b>{{ $r['vendor_name'] }}</b></td>
<td>{{ $r['phone'] }}</td>
<td class="right amt-debit">{{ CrmFormat::money($r['total_purchases']) }}</td>
<td class="right amt-credit">{{ CrmFormat::money($r['total_payments']) }}</td>
<td class="right"><b>{{ CrmFormat::money($r['outstanding_balance']) }}</b></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="vendOutBody"></div>
@endif
</div>
</div>
@endsection

@push('scripts')
<script>
window.switchOutstandingTab = function(tab) {
const active = tab === 'vendor' ? 'vendor' : 'customer';
document.querySelectorAll('[data-outstanding-tab]').forEach(function(btn) {
const isMatch = btn.getAttribute('data-outstanding-tab') === active;
btn.classList.toggle('active', isMatch);
btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
});
const custPane = document.getElementById('custOutstandingPane');
const vendPane = document.getElementById('vendOutstandingPane');
if (custPane) custPane.classList.toggle('hidden', active !== 'customer');
if (vendPane) vendPane.classList.toggle('hidden', active !== 'vendor');

const refreshBtn = document.getElementById('outstandingRefreshBtn');
if (refreshBtn) {
const url = new URL(refreshBtn.href, window.location.origin);
url.searchParams.set('tab', active);
refreshBtn.href = url.toString();
}
const heroPdfBtn = document.getElementById('outstandingHeroPdfBtn');
if (heroPdfBtn) {
heroPdfBtn.href = active === 'vendor'
  ? @json(route('outstanding.pdf', ['kind' => 'vendor']))
  : @json(route('outstanding.pdf', ['kind' => 'customer']));
heroPdfBtn.textContent = active === 'vendor' ? 'Download Vendor PDF' : 'Download Customer PDF';
}
if (window.history && window.history.replaceState) {
const currentUrl = new URL(window.location.href);
currentUrl.searchParams.set('tab', active);
window.history.replaceState({}, '', currentUrl.toString());
}

const searchId = active === 'vendor' ? 'vendOutSearch' : 'custOutSearch';
const tbodyId = active === 'vendor' ? 'vendOutBody' : 'custOutBody';
if (document.getElementById(tbodyId) && typeof window.filterTableRows === 'function') {
window.filterTableRows(searchId, tbodyId);
}
};
</script>
@endpush
