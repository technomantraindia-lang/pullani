@extends('layouts.app')

@section('title', 'Income & Expenses | Pullani Holidays CRM 7')
@section('page-title', 'Income & Expenses')

@section('content')
@use('App\Support\CrmFormat')
@php
$summary = $summary ?? ($rows[0] ?? [
    'customer_receipts' => 0,
    'vendor_payments' => 0,
    'business_expenses' => 0,
    'net_cash_movement' => 0,
]);
$counts = $counts ?? ['receipt' => 0, 'vendor_payment' => 0, 'expense' => 0];
$movements = $movements ?? [];
$expenseByCategory = $expenseByCategory ?? [];

$inflow = max(0.0, (float) $summary['customer_receipts']);
$vendOut = max(0.0, (float) $summary['vendor_payments']);
$expOut = max(0.0, (float) $summary['business_expenses']);
$net = (float) $summary['net_cash_movement'];
$totalOut = $vendOut + $expOut;

$baseScale = max(1.0, $inflow, $totalOut);
$inflowPctBar = $inflow > 0 ? round(min(100, ($inflow / $baseScale) * 100), 1) : 0;
$vendPctBar = $vendOut > 0 ? round(min(100, ($vendOut / $baseScale) * 100), 1) : 0;
$expPctBar = $expOut > 0 ? round(min(100, ($expOut / $baseScale) * 100), 1) : 0;

$netMargin = $inflow > 0 ? round(($net / $inflow) * 100, 1) : 0.0;
$vendShare = $inflow > 0 ? round(($vendOut / $inflow) * 100, 1) : 0.0;
$expShare = $inflow > 0 ? round(($expOut / $inflow) * 100, 1) : 0.0;

// SVG Donut allocation of total inflow / activity
$r = 54;
$circ = 2 * pi() * $r;
$retained = max(0.0, $net);
$donutSum = max(1.0, $retained + $vendOut + $expOut);
$allocSlices = [
    ['label' => 'Net Cash Retained', 'color' => '#16a34a', 'amount' => $retained],
    ['label' => 'Vendor Payouts', 'color' => '#ef8b2c', 'amount' => $vendOut],
    ['label' => 'Business Expenses', 'color' => '#dc2626', 'amount' => $expOut],
];
$offset = 0.0;
@endphp

<div class="page-hero">
<div>
<h1>Income &amp; Expenses</h1>
<div class="muted">Live cash movement summary from customer receipts, vendor payouts &amp; business expenses</div>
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
<strong>{{ CrmFormat::money($inflow) }}</strong>
<span class="stat-sub">{{ $counts['receipt'] }} {{ Str::plural('receipt', $counts['receipt']) }} from bookings</span>
</div>
<div class="stat-icon tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Vendor Payments</span>
<strong>{{ CrmFormat::money($vendOut) }}</strong>
<span class="stat-sub">{{ $counts['vendor_payment'] }} {{ Str::plural('payout', $counts['vendor_payment']) }} &middot; {{ $vendShare }}% of receipts</span>
</div>
<div class="stat-icon tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Business Expenses</span>
<strong>{{ CrmFormat::money($expOut) }}</strong>
<span class="stat-sub">{{ $counts['expense'] }} {{ Str::plural('entry', $counts['expense']) }} &middot; {{ $expShare }}% of receipts</span>
</div>
<div class="stat-icon tone-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 2v20l3-2 3 2 3-2 3 2 4-2V2z"/><path d="M8 8h8M8 12h8"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Net Cash Movement</span>
<strong>{{ CrmFormat::money($net) }}</strong>
<span class="stat-sub">{{ $netMargin }}% net cash margin</span>
</div>
<div class="stat-icon {{ $net >= 0 ? 'tone-teal' : 'tone-red' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg></div>
</div>
</div>

<div class="dash-grid">
<div class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 4 5-6"/></svg>
Cash Flow Breakdown
</div>
<span class="count-pill">{{ count($movements) }} {{ Str::plural('movement', count($movements)) }}</span>
</div>

<div class="cf-list">
<div class="cf-item">
<div class="cf-item-head">
<div>
<div class="cf-item-title">Customer Receipts (Inflow)</div>
<div class="cf-item-sub">{{ $counts['receipt'] }} recorded booking payments</div>
</div>
<div class="cf-item-amt amt-credit">+{{ CrmFormat::money($inflow) }}</div>
</div>
<div class="cf-track"><div class="cf-fill is-green" style="width:{{ $inflowPctBar }}%"></div></div>
</div>

<div class="cf-item">
<div class="cf-item-head">
<div>
<div class="cf-item-title">Vendor Payouts (Outflow)</div>
<div class="cf-item-sub">{{ $counts['vendor_payment'] }} supplier disbursements ({{ $vendShare }}% of receipts)</div>
</div>
<div class="cf-item-amt amt-debit">-{{ CrmFormat::money($vendOut) }}</div>
</div>
<div class="cf-track"><div class="cf-fill is-orange" style="width:{{ $vendPctBar }}%"></div></div>
</div>

<div class="cf-item">
<div class="cf-item-head">
<div>
<div class="cf-item-title">Business Expenses (Outflow)</div>
<div class="cf-item-sub">{{ $counts['expense'] }} operational expenses ({{ $expShare }}% of receipts)</div>
</div>
<div class="cf-item-amt amt-debit">-{{ CrmFormat::money($expOut) }}</div>
</div>
<div class="cf-track"><div class="cf-fill is-red" style="width:{{ $expPctBar }}%"></div></div>
</div>

<div class="cf-net-box {{ $net < 0 ? 'is-neg' : '' }}">
<div>
<span>Net Cash Position ({{ $net >= 0 ? 'Surplus' : 'Deficit' }})</span>
<strong>{{ CrmFormat::money($net) }}</strong>
</div>
<span class="pill {{ $net >= 0 ? 's-settled' : 's-due' }}">{{ $netMargin }}% Margin</span>
</div>
</div>
</div>

<div class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 3v9l6 3"/></svg>
Cash Allocation &amp; Expense Mix
</div>
<a href="{{ route('expenses.index') }}" class="dash-link">Manage Expenses</a>
</div>

<div class="donut-body">
<div class="donut-wrap">
<svg class="donut-svg" viewBox="0 0 140 140" role="img" aria-label="Cash allocation chart">
<circle cx="70" cy="70" r="{{ $r }}" fill="none" stroke="#eef2f6" stroke-width="18"></circle>
@if($inflow > 0 || $totalOut > 0)
@foreach($allocSlices as $slice)
@php
$len = ($slice['amount'] / $donutSum) * $circ;
@endphp
@if($len > 0)
<circle cx="70" cy="70" r="{{ $r }}" fill="none" stroke="{{ $slice['color'] }}" stroke-width="18" stroke-dasharray="{{ round($len, 2) }} {{ round($circ, 2) }}" stroke-dashoffset="-{{ round($offset, 2) }}"></circle>
@php $offset += $len; @endphp
@endif
@endforeach
@endif
</svg>
<div class="donut-center">
<strong>{{ $netMargin }}%</strong>
<span>Retained</span>
</div>
</div>

<div class="donut-legend">
@foreach($allocSlices as $slice)
<div class="legend-row">
<span class="legend-left"><span class="legend-dot" style="background:{{ $slice['color'] }}"></span>{{ $slice['label'] }}</span>
<span class="legend-val">{{ CrmFormat::money($slice['amount']) }}</span>
</div>
@endforeach
</div>
</div>

@if(!empty($expenseByCategory))
<div class="cf-cats">
@foreach($expenseByCategory as $cat)
<span class="cf-cat-chip">{{ $cat['category'] }}: <b>{{ CrmFormat::money($cat['total']) }}</b></span>
@endforeach
</div>
@endif
</div>
</div>

<div class="data-card">
<div class="filter-tabs" role="tablist" aria-label="Filter cash movements">
<button type="button" class="filter-tab active" data-cf-tab="all" onclick="window.filterCashFlow('all')">All Movements <span class="tab-cnt">{{ count($movements) }}</span></button>
<button type="button" class="filter-tab" data-cf-tab="receipt" onclick="window.filterCashFlow('receipt')">Customer Receipts <span class="tab-cnt">{{ $counts['receipt'] }}</span></button>
<button type="button" class="filter-tab" data-cf-tab="vendor_payment" onclick="window.filterCashFlow('vendor_payment')">Vendor Payouts <span class="tab-cnt">{{ $counts['vendor_payment'] }}</span></button>
<button type="button" class="filter-tab" data-cf-tab="expense" onclick="window.filterCashFlow('expense')">Business Expenses <span class="tab-cnt">{{ $counts['expense'] }}</span></button>
</div>
<div class="data-toolbar">
<div class="data-toolbar-left">
<b>Cash Flow Ledger</b>
<div class="search-wrap" style="max-width:300px">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="cfSearch" placeholder="Search customer, vendor, category, ref…" oninput="window.filterCashFlow()">
</div>
</div>
<span class="count-pill" id="cfCountPill">{{ count($movements) }} {{ Str::plural('entry', count($movements)) }}</span>
</div>

@if(empty($movements))
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg></div>
<div><b>No cash movements recorded yet</b></div>
<div class="muted" style="margin:4px 0 14px">Customer payments, vendor payouts, and business expenses will appear here automatically.</div>
<a href="{{ route('payments.index') }}" class="btn small">Record Customer Payment</a>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Date</th>
<th>Type</th>
<th>Party / Category</th>
<th>Details</th>
<th>Mode / Ref</th>
<th class="right">Amount</th>
</tr>
</thead>
<tbody id="cashFlowBody">
@foreach($movements as $m)
@php
$pillClass = match ($m['kind']) {
    'receipt' => 's-settled',
    'vendor_payment' => 's-followup',
    default => 's-due',
};
$searchText = strtolower($m['date'].' '.$m['kind_label'].' '.$m['party'].' '.$m['details'].' '.$m['mode'].' '.$m['reference']);
@endphp
<tr data-kind="{{ $m['kind'] }}" data-search="{{ $searchText }}">
<td>{{ $m['date'] }}</td>
<td><span class="pill {{ $pillClass }}">{{ $m['kind_label'] }}</span></td>
<td><b>{{ $m['party'] }}</b></td>
<td>{{ $m['details'] }}</td>
<td class="muted">{{ $m['mode'] }}@if($m['reference'] && $m['reference'] !== '—') &middot; {{ $m['reference'] }}@endif</td>
<td class="right {{ $m['sign'] === '+' ? 'amt-credit' : 'amt-debit' }}"><b>{{ $m['sign'] }}{{ CrmFormat::money($m['amount']) }}</b></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="cashFlowBody"></div>
@endif
</div>
@endsection

@push('scripts')
<script>
window._cfKind = 'all';
window.filterCashFlow = function(nextKind) {
if (typeof nextKind === 'string') {
window._cfKind = nextKind;
document.querySelectorAll('[data-cf-tab]').forEach(function(btn) {
btn.classList.toggle('active', btn.getAttribute('data-cf-tab') === nextKind);
});
}
const tbody = document.getElementById('cashFlowBody');
if (!tbody) return;
const q = (document.getElementById('cfSearch')?.value || '').trim().toLowerCase();
let shown = 0;
Array.from(tbody.rows).forEach(function(tr) {
const kindMatch = window._cfKind === 'all' || tr.getAttribute('data-kind') === window._cfKind;
const textMatch = !q || (tr.getAttribute('data-search') || '').includes(q);
const ok = kindMatch && textMatch;
tr.setAttribute('data-filter-hidden', ok ? '0' : '1');
if (ok) shown++;
});
const countPill = document.getElementById('cfCountPill');
if (countPill) countPill.textContent = shown + (shown === 1 ? ' entry' : ' entries');
if (typeof window.renderTablePage === 'function') {
window.renderTablePage('cashFlowBody', 1);
}
};
</script>
@endpush
