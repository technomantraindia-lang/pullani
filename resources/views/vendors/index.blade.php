@extends('layouts.app')

@section('title', 'Vendors | Pullani Holidays CRM 7')
@section('page-title', 'Vendors')

@section('content')
<div class="page-hero">
<div>
<h1>Vendors</h1>
<div class="muted">Manage hotels, airlines, DMCs and transport suppliers</div>
</div>
<button type="button" class="btn" onclick="window.openForm('vendors')">+ Add vendor</button>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="filter" placeholder="Search vendors…" oninput="window.filterTableRows('filter', 'tableBody')">
</div>
<a href="{{ route('vendors.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $vendors->count() }} {{ Str::plural('vendor', $vendors->count()) }}</span>
</div>

<div id="tableArea">
@if($vendors->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg></div>
<div><b>No vendors added yet</b></div>
<div class="muted" style="margin:4px 0 14px">Add your travel suppliers to track purchases, payables and vendor payments.</div>
<button type="button" class="btn small" onclick="window.openForm('vendors')">+ Add vendor</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Vendor</th>
<th>Contact</th>
<th>Phone</th>
<th>City</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="tableBody">
@foreach($vendors as $r)
<tr data-search="{{ strtolower(json_encode($r)) }}">
<td><b>{{ $r->vendor_name }}</b></td>
<td>{{ $r->contact_person ?: '—' }}</td>
<td>{{ $r->phone ?: '—' }}</td>
<td>{{ $r->city ?: '—' }}</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit vendor" aria-label="Edit vendor" onclick='window.openForm("vendors", @json($r))'><x-action-icon name="edit" /></button>
<form method="POST" action="{{ route('vendors.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete vendor" aria-label="Delete vendor"><x-action-icon name="delete" /></button>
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
