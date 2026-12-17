@extends('layouts.app')

@section('title', 'Payments | Pullani Holidays CRM 7')
@section('page-title', 'Payments')

@section('content')
@use('App\Support\CrmFormat')
<div class="page-hero">
<div>
<h1>Payments</h1>
<div class="muted">Track customer receipts and send instant WhatsApp payment confirmations</div>
</div>
<button type="button" class="btn" onclick="window.openForm('payments')">+ Add payment</button>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="filter" placeholder="Search payments…" oninput="window.filterTableRows('filter', 'tableBody')">
</div>
<a href="{{ route('payments.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $payments->count() }} {{ Str::plural('payment', $payments->count()) }}</span>
</div>

<div id="tableArea">
@if($payments->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></div>
<div><b>No payments recorded yet</b></div>
<div class="muted" style="margin:4px 0 14px">Record customer payments against bookings to update balances automatically.</div>
<button type="button" class="btn small" onclick="window.openForm('payments')">+ Add payment</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Date</th>
<th>Booking</th>
<th>Customer</th>
<th>Amount</th>
<th>Method</th>
<th>Reference</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="tableBody">
@foreach($payments as $r)
@php
$customer = $r->customer ?? $r->booking?->customer;
$waUrl = CrmFormat::whatsappUrl($customer?->phone, CrmFormat::paymentWhatsappText($r));
@endphp
<tr data-search="{{ strtolower(json_encode($r).' '.($customer?->full_name ?? '').' '.($r->booking?->referenceLabel() ?? '')) }}">
<td>{{ $r->payment_date }}</td>
<td><b>{{ $r->booking ? $r->booking->referenceLabel() : '' }}</b></td>
<td>{{ $customer?->full_name ?? 'Unknown customer' }}</td>
<td><b>{{ CrmFormat::money($r->amount) }}</b></td>
<td><span class="pill">{{ $r->payment_method ?: '—' }}</span></td>
<td>{{ $r->transaction_reference ?: '—' }}</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit payment" aria-label="Edit payment" onclick='window.openForm("payments", @json($r))'><x-action-icon name="edit" /></button>
@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn whatsapp btn-icon" title="Send receipt on WhatsApp" aria-label="Send receipt on WhatsApp"><x-action-icon name="whatsapp" /></a>
@else
<button type="button" class="btn whatsapp btn-icon" title="Send receipt on WhatsApp" aria-label="Send receipt on WhatsApp" onclick="alert('This customer has no valid mobile number saved.')"><x-action-icon name="whatsapp" /></button>
@endif
@if(auth()->user()?->isAdmin())
<form method="POST" action="{{ route('payments.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete payment" aria-label="Delete payment"><x-action-icon name="delete" /></button>
</form>
@endif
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
