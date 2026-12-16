@extends('layouts.app')

@section('title', 'Vendor Transactions | Pullani Holidays CRM 7')
@section('page-title', 'Vendor Transactions')

@section('content')
@use('App\Support\CrmFormat')
<div class="page-hero">
<div>
<h1>Vendor transactions</h1>
<div class="muted">Record supplier package costs and payments made to vendors</div>
</div>
<button type="button" class="btn" onclick="window.openForm('vendor_transactions')">+ Add vendor transaction</button>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="filter" placeholder="Search vendor transactions…" oninput="window.filterTableRows('filter', 'tableBody')">
</div>
<a href="{{ route('vendor-transactions.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $transactions->count() }} {{ Str::plural('transaction', $transactions->count()) }}</span>
</div>

<div id="tableArea">
@if($transactions->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3l4 4-4 4"/><path d="M3 7h18"/><path d="M7 21l-4-4 4-4"/><path d="M21 17H3"/></svg></div>
<div><b>No vendor transactions yet</b></div>
<div class="muted" style="margin:4px 0 14px">Log vendor purchase bills or vendor payments here.</div>
<button type="button" class="btn small" onclick="window.openForm('vendor_transactions')">+ Add vendor transaction</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Date</th>
<th>Vendor</th>
<th>Type</th>
<th>Amount</th>
<th>Reference</th>
<th>Booking</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="tableBody">
@foreach($transactions as $r)
@php
$waUrl = $r->transaction_type === 'Payment to Vendor'
    ? CrmFormat::whatsappUrl($r->vendor?->phone, CrmFormat::vendorPaymentWhatsappText($r))
    : null;
@endphp
<tr data-search="{{ strtolower(json_encode($r).' '.($r->vendor?->vendor_name ?? '').' '.($r->booking?->referenceLabel() ?? '')) }}">
<td>{{ $r->transaction_date }}</td>
<td><b>{{ $r->vendor?->vendor_name ?? '' }}</b></td>
<td><span class="pill {{ $r->transaction_type === 'Payment to Vendor' ? 's-confirmed' : 's-quotation' }}">{{ $r->transaction_type }}</span></td>
<td><b>{{ CrmFormat::money($r->amount) }}</b></td>
<td>{{ $r->reference ?: '—' }}</td>
<td>{{ $r->booking ? $r->booking->referenceLabel() : '—' }}</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit transaction" aria-label="Edit transaction" onclick='window.openForm("vendor_transactions", @json($r))'><x-action-icon name="edit" /></button>
@if($r->transaction_type === 'Payment to Vendor')
@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn whatsapp btn-icon" title="Send payment confirmation on WhatsApp" aria-label="Send payment confirmation on WhatsApp"><x-action-icon name="whatsapp" /></a>
@else
<button type="button" class="btn whatsapp btn-icon" title="Send payment confirmation on WhatsApp" aria-label="Send payment confirmation on WhatsApp" onclick="alert('This vendor has no valid phone number saved.')"><x-action-icon name="whatsapp" /></button>
@endif
@endif
<form method="POST" action="{{ route('vendor-transactions.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete transaction" aria-label="Delete transaction"><x-action-icon name="delete" /></button>
</form>
</div>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="tableBody"></div>
@endif
</div>
</div>
@endsection

@push('scripts')
@include('partials.crm-modals')
@endpush
