@extends('layouts.app')

@section('title', 'Customer Ledger | Pullani Holidays CRM 7')
@section('page-title', 'Customer Ledger')

@section('content')
@use('App\Support\CrmFormat')
@php
$waUrl = null;
if ($customer) {
    $waText = "Dear {$customer->full_name},\n\nPlease find your latest booking and payment ledger from Pullani Holidays attached.\nBooking charges: ".CrmFormat::money($totalCharges)."\nPayments received: ".CrmFormat::money($totalPaid)."\n".($balance >= 0 ? 'Balance due' : 'Advance').': '.CrmFormat::money(abs($balance))."\n\nThank you for choosing Pullani Holidays.";
    $waUrl = CrmFormat::whatsappUrl($customer->phone, $waText);
}
$allCharges = collect($customerSummaries)->sum('total_bookings');
$allPaid = collect($customerSummaries)->sum('total_payments');
$allDue = collect($customerSummaries)->sum('outstanding_balance');
@endphp

<div class="page-hero">
<div>
<h1>Customer-wise Ledger</h1>
<div class="muted">Select one customer to view, print PDF, or share their complete booking and payment statement on WhatsApp.</div>
</div>
<div class="actions">
<a href="{{ route('customer-ledger.index', array_filter(['customer' => $selectedId])) }}" class="btn secondary">Refresh</a>
@if($customer)
<a href="{{ route('customer-ledger.print', ['customer' => $customer->id]) }}" target="_blank" rel="noopener" class="btn">Download Customer PDF</a>
@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn secondary" onclick="alert('WhatsApp opened. First save the ledger as PDF, then attach that PDF in the chat and press Send.')">WhatsApp Ledger</a>
@else
<button type="button" class="btn secondary" onclick="alert('This customer has no valid mobile number saved.')">WhatsApp Ledger</button>
@endif
@else
<button type="button" class="btn" disabled>Download Customer PDF</button>
<button type="button" class="btn secondary" disabled>WhatsApp Ledger</button>
@endif
</div>
</div>

<div class="selector-card">
<div class="selector-box">
<label for="customerLedgerSelect">Select Customer Account</label>
<select class="search" id="customerLedgerSelect" onchange="window.location='{{ route('customer-ledger.index') }}'+(this.value?'?customer='+encodeURIComponent(this.value):'')">
<option value="">Choose customer…</option>
@foreach($customers as $c)
<option value="{{ $c->id }}" {{ $c->id === $selectedId ? 'selected' : '' }}>{{ $c->full_name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>
@endforeach
</select>
</div>

@if($customer)
<div class="profile-strip">
<div class="profile-avatar">{{ strtoupper(substr($customer->full_name, 0, 1)) }}</div>
<div class="profile-meta">
<b>{{ $customer->full_name }}</b>
<span>{{ $customer->phone ?: 'No phone' }} · {{ $customer->email ?: 'No email' }}@if($customer->city) · {{ $customer->city }}@endif</span>
</div>
<a href="{{ route('customer-ledger.index') }}" class="btn secondary small">All Customers</a>
</div>
@else
<div class="profile-strip">
<div class="profile-avatar">?</div>
<div class="profile-meta">
<b>No customer selected</b>
<span>Choose from the dropdown or click any customer below</span>
</div>
</div>
@endif
</div>

@if($customer)
<div class="stats cols-3">
<div class="stat">
<div class="stat-info">
<span class="muted">Total Booking Charges</span>
<strong>{{ CrmFormat::money($totalCharges) }}</strong>
<span class="stat-sub">Gross debits</span>
</div>
<div class="stat-icon tone-navy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Total Payments Received</span>
<strong>{{ CrmFormat::money($totalPaid) }}</strong>
<span class="stat-sub">Total credits</span>
</div>
<div class="stat-icon tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">{{ $balance >= 0 ? 'Balance Due' : 'Advance' }}</span>
<strong>{{ CrmFormat::money(abs($balance)) }}</strong>
<span class="stat-sub">{{ $balance >= 0 ? 'Receivable from customer' : 'Credit advance' }}</span>
</div>
<div class="stat-icon {{ $balance > 0 ? 'tone-red' : 'tone-teal' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
</div>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<b>Statement Transactions</b>
</div>
<span class="count-pill">{{ count($entries) }} {{ Str::plural('entry', count($entries)) }}</span>
</div>
<div class="tablewrap">
<table style="min-width:1120px">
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
<tbody id="customerLedgerBody">
@forelse($entries as $x)
<tr>
<td>{{ CrmFormat::fmtDate($x['date']) }}</td>
<td><span class="pill {{ $x['debit'] ? 's-quotation' : 's-converted' }}">{{ $x['entry'] }}</span></td>
<td><b>{{ $x['booking'] }}</b></td>
<td>{{ $x['details'] }}</td>
<td>{{ $x['mode'] }}</td>
<td>{{ $x['reference'] }}</td>
<td>{{ $x['notes'] ?: '—' }}</td>
<td class="right amt-debit">{{ $x['debit'] ? CrmFormat::money($x['debit']) : '—' }}</td>
<td class="right amt-credit">{{ $x['credit'] ? CrmFormat::money($x['credit']) : '—' }}</td>
<td class="right"><b>{{ CrmFormat::money($x['running_balance']) }}</b></td>
</tr>
@empty
<tr><td colspan="10" class="empty">No bookings or payments found for this customer.</td></tr>
@endforelse
</tbody>
<tfoot>
<tr>
<th colspan="7">Totals</th>
<th class="right">{{ CrmFormat::money($totalCharges) }}</th>
<th class="right">{{ CrmFormat::money($totalPaid) }}</th>
<th class="right">{{ CrmFormat::money($balance) }}</th>
</tr>
</tfoot>
</table>
</div>
<div class="table-pager" data-pager-for="customerLedgerBody"></div>
</div>
@else
<div class="stats">
<div class="stat">
<div class="stat-info">
<span class="muted">Customers</span>
<strong>{{ $customers->count() }}</strong>
<span class="stat-sub">Total customer accounts</span>
</div>
<div class="stat-icon tone-teal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Total Billed</span>
<strong>{{ CrmFormat::money($allCharges) }}</strong>
<span class="stat-sub">All booking charges</span>
</div>
<div class="stat-icon tone-navy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Total Collected</span>
<strong>{{ CrmFormat::money($allPaid) }}</strong>
<span class="stat-sub">All customer receipts</span>
</div>
<div class="stat-icon tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Net Receivable</span>
<strong>{{ CrmFormat::money($allDue) }}</strong>
<span class="stat-sub">Outstanding across accounts</span>
</div>
<div class="stat-icon tone-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg></div>
</div>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="ledgerCustomerSearch" placeholder="Quick search customer ledger…" oninput="window.filterTableRows('ledgerCustomerSearch', 'ledgerSummaryBody')">
</div>
</div>
<span class="count-pill">{{ count($customerSummaries) }} {{ Str::plural('account', count($customerSummaries)) }}</span>
</div>

@if(empty($customerSummaries))
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></div>
<div><b>No customer accounts yet</b></div>
<div class="muted" style="margin:4px 0 14px">Add customers and bookings first to generate customer-wise statements.</div>
<a href="{{ route('customers.index') }}" class="btn small">Go to Customers</a>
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
<th class="right">Balance</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>
<tbody id="ledgerSummaryBody">
@foreach($customerSummaries as $cs)
<tr data-search="{{ strtolower($cs['customer_name'].' '.$cs['phone'].' '.$cs['account_status']) }}">
<td><b>{{ $cs['customer_name'] }}</b></td>
<td>{{ $cs['phone'] }}</td>
<td class="right">{{ CrmFormat::money($cs['total_bookings']) }}</td>
<td class="right amt-credit">{{ CrmFormat::money($cs['total_payments']) }}</td>
<td class="right"><b>{{ CrmFormat::money($cs['outstanding_balance']) }}</b></td>
<td><span class="pill {{ $cs['account_status'] === 'Due' ? 's-due' : 's-settled' }}">{{ $cs['account_status'] }}</span></td>
<td><a href="{{ route('customer-ledger.index', ['customer' => $cs['customer_id']]) }}" class="btn small">Open Ledger</a></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="ledgerSummaryBody"></div>
@endif
</div>
@endif
@endsection
