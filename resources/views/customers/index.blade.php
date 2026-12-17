@extends('layouts.app')

@section('title', 'Customers | Pullani Holidays CRM 7')
@section('page-title', 'Customers')

@section('content')
@use('App\Support\CrmFormat')
<div class="page-hero">
<div>
<h1>Customers</h1>
<div class="muted">Add, view and edit customer profiles</div>
</div>
<button type="button" class="btn" onclick="window.openForm('customers')">+ Add customer</button>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="filter" placeholder="Search customers…" oninput="window.filterTableRows('filter', 'tableBody')">
</div>
<a href="{{ route('customers.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $customers->count() }} {{ Str::plural('customer', $customers->count()) }}</span>
</div>

<div id="tableArea">
@if($customers->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
<div><b>No customers added yet</b></div>
<div class="muted" style="margin:4px 0 14px">Add a customer profile or convert a lead from Lead Management.</div>
<button type="button" class="btn small" onclick="window.openForm('customers')">+ Add customer</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Customer</th>
<th>Phone</th>
<th>Email</th>
<th>City</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="tableBody">
@foreach($customers as $r)
@php
$waUrl = CrmFormat::whatsappUrl($r->phone, CrmFormat::customerWhatsappText($r));
@endphp
<tr data-search="{{ strtolower(json_encode($r)) }}">
<td><b>{{ $r->full_name }}</b></td>
<td>{{ $r->phone ?: '—' }}</td>
<td>{{ $r->email ?: '—' }}</td>
<td>{{ $r->city ?: '—' }}</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit customer" aria-label="Edit customer" onclick='window.openForm("customers", @json($r))'><x-action-icon name="edit" /></button>
@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn whatsapp btn-icon" title="Send on WhatsApp" aria-label="Send on WhatsApp"><x-action-icon name="whatsapp" /></a>
@else
<button type="button" class="btn whatsapp btn-icon" title="Send on WhatsApp" aria-label="Send on WhatsApp" onclick="alert('This customer has no valid mobile number saved.')"><x-action-icon name="whatsapp" /></button>
@endif
@if(auth()->user()?->isAdmin())
<form method="POST" action="{{ route('customers.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete customer" aria-label="Delete customer"><x-action-icon name="delete" /></button>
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
