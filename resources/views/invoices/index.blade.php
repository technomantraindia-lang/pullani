@extends('layouts.app')

@section('title', 'Invoices | Pullani Holidays CRM 7')
@section('page-title', 'Invoices')

@section('content')
@use('App\Support\CrmFormat')
<div class="page-hero">
<div>
<h1>Invoices</h1>
<div class="muted">Create itemized invoices, print A4 copies and share on WhatsApp</div>
</div>
<button type="button" class="btn" onclick="window.openForm('invoices')">+ Add invoice</button>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="filter" placeholder="Search invoices…" oninput="window.filterTableRows('filter', 'tableBody')">
</div>
<a href="{{ route('invoices.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $invoices->count() }} {{ Str::plural('invoice', $invoices->count()) }}</span>
</div>

<div id="tableArea">
@if($invoices->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg></div>
<div><b>No invoices generated yet</b></div>
<div class="muted" style="margin:4px 0 14px">Create your first travel invoice linked to a booking.</div>
<button type="button" class="btn small" onclick="window.openForm('invoices')">+ Add invoice</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Invoice</th>
<th>Date</th>
<th>Customer</th>
<th>Booking</th>
<th class="right">Invoice Amount</th>
<th>GST</th>
<th class="right">Total Amount</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="tableBody">
@foreach($invoices as $r)
@php
$customer = $r->customer ?? $r->booking?->customer;
$waUrl = CrmFormat::whatsappUrl($customer?->phone, CrmFormat::invoiceWhatsappText($r));
$taxInfo = CrmFormat::invoiceTaxBreakdown($r);
$gstRateLabel = $taxInfo['gst_rate'] > 0
    ? number_format($taxInfo['gst_rate'], $taxInfo['gst_rate'] == (int) $taxInfo['gst_rate'] ? 0 : 2).'%'
    : '';
@endphp
<tr data-search="{{ strtolower(json_encode($r).' '.($customer?->full_name ?? '').' '.($r->booking?->referenceLabel() ?? '')) }}">
<td><b>{{ $r->invoice_number }}</b></td>
<td>{{ $r->invoice_date }}</td>
<td>{{ $customer?->full_name ?? 'Unknown customer' }}</td>
<td>{{ $r->booking ? $r->booking->referenceLabel() : '' }}</td>
<td class="right">{{ CrmFormat::money($taxInfo['base_amount']) }}</td>
<td>
@if($taxInfo['gst_amount'] > 0 || $taxInfo['gst_rate'] > 0)
<span class="pill s-confirmed">{{ $gstRateLabel }} &middot; {{ CrmFormat::money($taxInfo['gst_amount']) }}</span>
@else
<span class="muted">No GST</span>
@endif
</td>
<td class="right"><b>{{ CrmFormat::money($taxInfo['total_amount']) }}</b></td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit invoice" aria-label="Edit invoice" onclick='window.openForm("invoices", @json($r))'><x-action-icon name="edit" /></button>
@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn whatsapp btn-icon" title="Send on WhatsApp" aria-label="Send on WhatsApp"><x-action-icon name="whatsapp" /></a>
@else
<button type="button" class="btn whatsapp btn-icon" title="Send on WhatsApp" aria-label="Send on WhatsApp" onclick="alert('This customer has no valid mobile number saved.')"><x-action-icon name="whatsapp" /></button>
@endif
<a href="{{ route('invoices.print', $r) }}" target="_blank" rel="noopener" class="btn secondary btn-icon" title="Print / Save PDF" aria-label="Print / Save PDF"><x-action-icon name="print" /></a>
@if(auth()->user()?->isAdmin())
<form method="POST" action="{{ route('invoices.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete invoice" aria-label="Delete invoice"><x-action-icon name="delete" /></button>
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
