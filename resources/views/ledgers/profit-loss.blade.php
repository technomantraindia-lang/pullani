@extends('layouts.app')

@section('title', 'Profit & Loss Statement | Pullani Holidays CRM 7')
@section('page-title', 'Profit & Loss Statement')

@section('content')
@use('App\Support\CrmFormat')
@php
$activeTab = request()->query('tab') === 'customer' ? 'customer' : 'booking';
$totalBookingAmount = (float) ($summary['total_booking_amount'] ?? 0);
$totalVendorPurchase = (float) ($summary['total_vendor_purchase'] ?? 0);
$totalBookingExpense = (float) ($summary['total_booking_expense'] ?? 0);
$bookingProfit = (float) ($summary['booking_profit'] ?? 0);
$marginPct = (float) ($summary['margin_pct'] ?? 0);
$unallocExp = (float) ($summary['unallocated_expenses'] ?? 0);
$unallocVend = (float) ($summary['unallocated_vendor_purchases'] ?? 0);
$overallNet = (float) ($summary['overall_net_profit'] ?? 0);
@endphp

<div class="page-hero">
<div>
<span class="hero-badge">Accounts &middot; Profit &amp; Loss</span>
<h1>Profit &amp; Loss Statement</h1>
<div class="muted">Booking amount &minus; vendor purchase &minus; booking expenses = Profit / Loss (Booking ID wise &amp; Customer wise).</div>
</div>
<div class="actions">
<a href="{{ route('profit-loss.index', ['tab' => $activeTab]) }}" id="pnlRefreshBtn" class="btn secondary">Refresh</a>
<a href="{{ route('profit-loss.pdf', ['kind' => $activeTab]) }}" id="pnlHeroPdfBtn" class="btn">{{ $activeTab === 'customer' ? 'Download Customer P&L PDF' : 'Download Booking P&L PDF' }}</a>
</div>
</div>

<div class="stats">
<div class="stat">
<div class="stat-info">
<span class="muted">Booking Amount</span>
<strong>{{ CrmFormat::money($totalBookingAmount) }}</strong>
<span class="stat-sub">{{ count($bookingRows) }} {{ Str::plural('booking', count($bookingRows)) }} across {{ count($customerRows) }} customers</span>
</div>
<div class="stat-icon tone-navy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Vendor Purchase</span>
<strong>{{ CrmFormat::money($totalVendorPurchase) }}</strong>
<span class="stat-sub">Booking-linked supplier purchases</span>
</div>
<div class="stat-icon tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Booking Expenses</span>
<strong>{{ CrmFormat::money($totalBookingExpense) }}</strong>
<span class="stat-sub">Booking-linked direct expenses</span>
</div>
<div class="stat-icon tone-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 2v20l3-2 3 2 3-2 3 2 4-2V2z"/><path d="M8 8h8M8 12h8"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Booking Profit ({{ $marginPct }}%)</span>
<strong style="color:{{ $bookingProfit >= 0 ? '#047857' : '#b91c1c' }}">{{ CrmFormat::money($bookingProfit) }}</strong>
<span class="stat-sub">General overhead: {{ CrmFormat::money($unallocExp + $unallocVend) }} &middot; Net: {{ CrmFormat::money($overallNet) }}</span>
</div>
<div class="stat-icon {{ $bookingProfit >= 0 ? 'tone-green' : 'tone-red' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></div>
</div>
</div>

<div class="data-card">
<div class="filter-tabs" role="tablist" aria-label="Profit & Loss views">
<button type="button" role="tab" aria-selected="{{ $activeTab === 'booking' ? 'true' : 'false' }}" class="filter-tab {{ $activeTab === 'booking' ? 'active' : '' }}" data-pnl-tab="booking" onclick="window.switchPnlTab('booking')">
Booking ID Wise <span class="tab-cnt">{{ count($bookingRows) }}</span>
</button>
<button type="button" role="tab" aria-selected="{{ $activeTab === 'customer' ? 'true' : 'false' }}" class="filter-tab {{ $activeTab === 'customer' ? 'active' : '' }}" data-pnl-tab="customer" onclick="window.switchPnlTab('customer')">
Customer Wise <span class="tab-cnt">{{ count($customerRows) }}</span>
</button>
</div>

<div id="bookingPnlPane" class="{{ $activeTab === 'customer' ? 'hidden' : '' }}">
<div class="data-toolbar">
<div class="data-toolbar-left">
<b>Booking ID Wise P&amp;L</b>
<div class="search-wrap" style="max-width:280px">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="bookingPnlSearch" placeholder="Search booking ID, customer, package…" oninput="window.filterTableRows('bookingPnlSearch', 'bookingPnlBody')">
</div>
</div>
<div class="actions">
<span class="count-pill">{{ count($bookingRows) }} {{ Str::plural('booking', count($bookingRows)) }}</span>
<a href="{{ route('profit-loss.pdf', ['kind' => 'booking']) }}" class="btn secondary small">Download Booking P&amp;L PDF</a>
</div>
</div>
@if(empty($bookingRows))
<div class="empty-box">
<div><b>No bookings recorded yet</b></div>
<div class="muted" style="margin:4px 0 14px">Add bookings, vendor purchases, and booking expenses to view Booking ID wise Profit &amp; Loss.</div>
<a href="{{ route('bookings.index') }}" class="btn small">Go to Bookings</a>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Booking ID</th>
<th>Customer</th>
<th>Package / Tour</th>
<th>Status</th>
<th class="right">Booking Amount</th>
<th class="right">Vendor Purchase</th>
<th class="right">Booking Expense</th>
<th class="right">Profit / Loss</th>
<th class="right">Margin</th>
</tr>
</thead>
<tbody id="bookingPnlBody">
@foreach($bookingRows as $r)
<tr data-search="{{ strtolower($r['booking_ref'].' '.$r['customer_name'].' '.$r['package_name'].' '.$r['booking_status'].' '.$r['tour_type']) }}">
<td>
<b>{{ $r['booking_ref'] }}</b>
<div class="muted" style="font-size:11.5px">{{ CrmFormat::fmtDate($r['booking_date']) }}</div>
</td>
<td>
<b>{{ $r['customer_name'] }}</b>
<div class="muted" style="font-size:11.5px">{{ $r['customer_phone'] }}</div>
</td>
<td>{{ $r['package_name'] }} <span class="pill p-cold" style="margin-left:4px">{{ $r['tour_type'] }}</span></td>
<td><span class="pill">{{ $r['booking_status'] }}</span></td>
<td class="right">{{ CrmFormat::money($r['booking_amount']) }}</td>
<td class="right amt-debit">{{ CrmFormat::money($r['vendor_purchase']) }}</td>
<td class="right amt-debit">{{ CrmFormat::money($r['booking_expense']) }}</td>
<td class="right"><b style="color:{{ $r['profit'] >= 0 ? '#047857' : '#b91c1c' }}">{{ CrmFormat::money($r['profit']) }}</b></td>
<td class="right"><span class="pill {{ $r['profit'] >= 0 ? 's-confirmed' : 's-cancelled' }}">{{ $r['margin_pct'] }}%</span></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="bookingPnlBody"></div>
@endif
</div>

<div id="customerPnlPane" class="{{ $activeTab === 'customer' ? '' : 'hidden' }}">
<div class="data-toolbar">
<div class="data-toolbar-left">
<b>Customer Wise P&amp;L</b>
<div class="search-wrap" style="max-width:280px">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="customerPnlSearch" placeholder="Search customer name or phone…" oninput="window.filterTableRows('customerPnlSearch', 'customerPnlBody')">
</div>
</div>
<div class="actions">
<span class="count-pill">{{ count($customerRows) }} {{ Str::plural('customer', count($customerRows)) }}</span>
<a href="{{ route('profit-loss.pdf', ['kind' => 'customer']) }}" class="btn secondary small">Download Customer P&amp;L PDF</a>
</div>
</div>
@if(empty($customerRows))
<div class="empty-box">
<div><b>No customer bookings yet</b></div>
<div class="muted" style="margin:4px 0 14px">Customer-wise Profit &amp; Loss is calculated automatically from customer bookings and linked costs.</div>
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
<th class="right">Booking Amount</th>
<th class="right">Vendor Purchase</th>
<th class="right">Booking Expense</th>
<th class="right">Profit / Loss</th>
<th class="right">Margin</th>
</tr>
</thead>
<tbody id="customerPnlBody">
@foreach($customerRows as $r)
<tr data-search="{{ strtolower($r['customer_name'].' '.$r['phone']) }}">
<td><b>{{ $r['customer_name'] }}</b></td>
<td>{{ $r['phone'] }}</td>
<td class="right">{{ $r['bookings_count'] }}</td>
<td class="right">{{ CrmFormat::money($r['booking_amount']) }}</td>
<td class="right amt-debit">{{ CrmFormat::money($r['vendor_purchase']) }}</td>
<td class="right amt-debit">{{ CrmFormat::money($r['booking_expense']) }}</td>
<td class="right"><b style="color:{{ $r['profit'] >= 0 ? '#047857' : '#b91c1c' }}">{{ CrmFormat::money($r['profit']) }}</b></td>
<td class="right"><span class="pill {{ $r['profit'] >= 0 ? 's-confirmed' : 's-cancelled' }}">{{ $r['margin_pct'] }}%</span></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="customerPnlBody"></div>
@endif
</div>
</div>
@endsection

@push('scripts')
<script>
window.switchPnlTab = function(tab) {
  const active = tab === 'customer' ? 'customer' : 'booking';
  document.querySelectorAll('[data-pnl-tab]').forEach(function(btn) {
    const isMatch = btn.getAttribute('data-pnl-tab') === active;
    btn.classList.toggle('active', isMatch);
    btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
  });
  const bookPane = document.getElementById('bookingPnlPane');
  const custPane = document.getElementById('customerPnlPane');
  if (bookPane) bookPane.classList.toggle('hidden', active !== 'booking');
  if (custPane) custPane.classList.toggle('hidden', active !== 'customer');

  const refreshBtn = document.getElementById('pnlRefreshBtn');
  if (refreshBtn) {
    const url = new URL(refreshBtn.href, window.location.origin);
    url.searchParams.set('tab', active);
    refreshBtn.href = url.toString();
  }
  const heroPdfBtn = document.getElementById('pnlHeroPdfBtn');
  if (heroPdfBtn) {
    heroPdfBtn.href = active === 'customer'
      ? @json(route('profit-loss.pdf', ['kind' => 'customer']))
      : @json(route('profit-loss.pdf', ['kind' => 'booking']));
    heroPdfBtn.textContent = active === 'customer' ? 'Download Customer P&L PDF' : 'Download Booking P&L PDF';
  }
  if (window.history && window.history.replaceState) {
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('tab', active);
    window.history.replaceState({}, '', currentUrl.toString());
  }

  const searchId = active === 'customer' ? 'customerPnlSearch' : 'bookingPnlSearch';
  const tbodyId = active === 'customer' ? 'customerPnlBody' : 'bookingPnlBody';
  if (document.getElementById(tbodyId) && typeof window.filterTableRows === 'function') {
    window.filterTableRows(searchId, tbodyId);
  }
};
</script>
@endpush
