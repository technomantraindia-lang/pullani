@extends('layouts.app')

@section('title', 'Bookings | Pullani Holidays CRM 7')
@section('page-title', 'Bookings')

@section('content')
@use('App\Support\CrmFormat')
<div class="page-hero">
<div>
<h1>Bookings</h1>
<div class="muted">Manage holiday bookings, passenger counts &amp; payment balances</div>
</div>
<button type="button" class="btn" onclick="window.openForm('bookings')">+ Add booking</button>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="filter" placeholder="Search bookings…" oninput="window.filterTableRows('filter', 'tableBody')">
</div>
<a href="{{ route('bookings.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $bookings->count() }} {{ Str::plural('booking', $bookings->count()) }}</span>
</div>

<div id="tableArea">
@if($bookings->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
<div><b>No bookings recorded yet</b></div>
<div class="muted" style="margin:4px 0 14px">Create your first holiday booking linked to a customer.</div>
<button type="button" class="btn small" onclick="window.openForm('bookings')">+ Add booking</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Reference</th>
<th>Customer</th>
<th>Travel start</th>
<th>Pax</th>
<th>Final amount</th>
<th>Received</th>
<th>Balance</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="tableBody">
@foreach($bookings as $r)
@php
$waUrl = CrmFormat::whatsappUrl($r->customer?->phone, CrmFormat::bookingStatusWhatsappText($r));
$bStatusClass = match($r->booking_status) {
    'Enquiry' => 's-enquiry',
    'Confirmed' => 's-confirmed',
    'On Tour' => 's-ontour',
    'Completed' => 's-completed',
    'Cancelled' => 's-cancelled',
    default => '',
};
@endphp
<tr data-search="{{ strtolower(json_encode($r).' '.($r->customer?->full_name ?? '')) }}">
<td>
<b>{{ $r->referenceLabel() }}</b>
<div class="muted" style="font-size:11.5px;margin-top:2px">{{ $r->tour_type ?: 'Domestic' }}@if($r->flight_pnr) · PNR: {{ $r->flight_pnr }}@endif</div>
</td>
<td>{{ $r->customer?->full_name ?? 'Unknown customer' }}</td>
<td>{{ $r->travel_start_date ?: '—' }}</td>
<td>{{ $r->passenger_count }}</td>
<td>{{ CrmFormat::money($r->final_amount) }}</td>
<td>{{ CrmFormat::money($r->amount_received) }}</td>
<td>{{ CrmFormat::money($r->balance_amount) }}</td>
<td>
<form method="POST" action="{{ route('bookings.status', $r) }}" style="margin:0">
@csrf
@method('PATCH')
<select name="booking_status" class="status-select status-pill {{ $bStatusClass }}" aria-label="Change booking status" onchange="this.form.submit()">
@foreach(['Enquiry', 'Confirmed', 'On Tour', 'Completed', 'Cancelled'] as $st)
<option value="{{ $st }}" {{ $r->booking_status === $st ? 'selected' : '' }}>{{ $st }}</option>
@endforeach
</select>
</form>
</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit booking" aria-label="Edit booking" onclick='window.openForm("bookings", @json($r))'><x-action-icon name="edit" /></button>
@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn whatsapp btn-icon" title="Send {{ $r->booking_status }} message on WhatsApp" aria-label="Send {{ $r->booking_status }} message on WhatsApp"><x-action-icon name="whatsapp" /></a>
@else
<button type="button" class="btn whatsapp btn-icon" title="Send {{ $r->booking_status }} message on WhatsApp" aria-label="Send {{ $r->booking_status }} message on WhatsApp" onclick="alert('This customer has no valid mobile number saved.')"><x-action-icon name="whatsapp" /></button>
@endif
@if(auth()->user()?->isAdmin())
<form method="POST" action="{{ route('bookings.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete booking" aria-label="Delete booking"><x-action-icon name="delete" /></button>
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
