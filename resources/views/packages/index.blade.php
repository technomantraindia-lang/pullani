@extends('layouts.app')

@section('title', 'Travel Packages | Pullani Holidays CRM 7')
@section('page-title', 'Travel Packages')

@section('content')
@use('App\Support\CrmFormat')
<div class="page-hero">
<div>
<h1>Travel packages</h1>
<div class="muted">Create and manage reusable tour packages and standard pricing</div>
</div>
<button type="button" class="btn" onclick="window.openForm('packages')">+ Add package</button>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="filter" placeholder="Search travel packages…" oninput="window.filterTableRows('filter', 'tableBody')">
</div>
<a href="{{ route('packages.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $packages->count() }} {{ Str::plural('package', $packages->count()) }}</span>
</div>

<div id="tableArea">
@if($packages->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg></div>
<div><b>No packages created yet</b></div>
<div class="muted" style="margin:4px 0 14px">Add holiday packages so your team can select them quickly during bookings.</div>
<button type="button" class="btn small" onclick="window.openForm('packages')">+ Add package</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Package</th>
<th>Destination</th>
<th>Duration</th>
<th>Price</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="tableBody">
@foreach($packages as $r)
<tr data-search="{{ strtolower(json_encode($r)) }}">
<td><b>{{ $r->package_name }}</b></td>
<td>{{ $r->destination ?: '—' }}</td>
<td>{{ $r->duration ?: '—' }}</td>
<td><b>{{ CrmFormat::money($r->selling_price) }}</b></td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit package" aria-label="Edit package" onclick='window.openForm("packages", @json($r))'><x-action-icon name="edit" /></button>
@if(auth()->user()?->isAdmin())
<form method="POST" action="{{ route('packages.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete package" aria-label="Delete package"><x-action-icon name="delete" /></button>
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
