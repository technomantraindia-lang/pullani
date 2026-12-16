@extends('layouts.app')

@section('title', 'Vendor Payments | Pullani Holidays CRM 7')
@section('page-title', 'Vendor Payments')

@section('content')
@use('App\Support\CrmFormat')
<div class="page-hero">
<div>
<h1>Vendor Payments</h1>
<div class="muted">Record payments made to vendors against the related booking. Payments reduce vendor payable balances and do not affect customer receipts.</div>
</div>
<button type="button" class="btn" onclick="window.openVendorPaymentForm('{{ route('vendor-payments.index') }}')">+ Record Vendor Payment</button>
</div>

<div class="stats cols-2">
<div class="stat">
<div class="stat-info">
<span class="muted">Payments Recorded</span>
<strong>{{ $transactions->count() }}</strong>
<span class="stat-sub">Completed vendor payouts</span>
</div>
<div class="stat-icon tone-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Total Paid to Vendors</span>
<strong>{{ CrmFormat::money($transactions->sum('amount')) }}</strong>
<span class="stat-sub">Cumulative supplier disbursements</span>
</div>
<div class="stat-icon tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
</div>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="vendorPaymentFilter" placeholder="Search vendor, booking, reference…" oninput="window.filterTableRows('vendorPaymentFilter', 'tableBody')">
</div>
<a href="{{ route('vendor-payments.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $transactions->count() }} {{ Str::plural('payment', $transactions->count()) }}</span>
</div>

<div id="vendorPaymentTable">
@if($transactions->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
<div><b>No vendor payments recorded yet</b></div>
<div class="muted" style="margin:4px 0 14px">Record your first payment to a vendor linked to a booking.</div>
<button type="button" class="btn small" onclick="window.openVendorPaymentForm('{{ route('vendor-payments.index') }}')">+ Record Vendor Payment</button>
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
$waUrl = CrmFormat::whatsappUrl($r->vendor?->phone, CrmFormat::vendorPaymentWhatsappText($r));
@endphp
<tr data-search="{{ strtolower(json_encode($r).' '.($r->vendor?->vendor_name ?? '').' '.($r->booking?->referenceLabel() ?? '')) }}">
<td>{{ $r->transaction_date }}</td>
<td><b>{{ $r->vendor?->vendor_name ?? '' }}</b></td>
<td><span class="pill s-confirmed">{{ $r->transaction_type }}</span></td>
<td><b>{{ CrmFormat::money($r->amount) }}</b></td>
<td>{{ $r->reference ?: '—' }}</td>
<td>{{ $r->booking ? $r->booking->referenceLabel() : '—' }}</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit payment" aria-label="Edit payment" onclick='window.openForm("vendor_transactions", @json($r), "{{ route('vendor-payments.index') }}")'><x-action-icon name="edit" /></button>
@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn whatsapp btn-icon" title="Send payment confirmation on WhatsApp" aria-label="Send payment confirmation on WhatsApp"><x-action-icon name="whatsapp" /></a>
@else
<button type="button" class="btn whatsapp btn-icon" title="Send payment confirmation on WhatsApp" aria-label="Send payment confirmation on WhatsApp" onclick="alert('This vendor has no valid phone number saved.')"><x-action-icon name="whatsapp" /></button>
@endif
<form method="POST" action="{{ route('vendor-transactions.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<input type="hidden" name="_redirect" value="{{ route('vendor-payments.index') }}">
<button type="submit" class="btn danger btn-icon" title="Delete payment" aria-label="Delete payment"><x-action-icon name="delete" /></button>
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
