@extends('layouts.app')

@section('title', 'Business Expenses | Pullani Holidays CRM 7')
@section('page-title', 'Business Expenses')

@section('content')
@use('App\Support\CrmFormat')
<div class="page-hero">
<div>
<h1>Business expenses</h1>
<div class="muted">Track office rent, marketing, salaries and operational expenses</div>
</div>
<button type="button" class="btn" onclick="window.openForm('expenses')">+ Add expense</button>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="filter" placeholder="Search business expenses…" oninput="window.filterTableRows('filter', 'tableBody')">
</div>
<a href="{{ route('expenses.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $expenses->count() }} {{ Str::plural('expense', $expenses->count()) }}</span>
</div>

<div id="tableArea">
@if($expenses->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 2v20l3-2 3 2 3-2 3 2 4-2V2z"/><path d="M8 8h8M8 12h8"/></svg></div>
<div><b>No business expenses recorded yet</b></div>
<div class="muted" style="margin:4px 0 14px">Add office, staff or marketing expenses to reflect them in Income &amp; Expenses.</div>
<button type="button" class="btn small" onclick="window.openForm('expenses')">+ Add expense</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Date</th>
<th>Category</th>
<th>Description</th>
<th>Amount</th>
<th>Method</th>
<th>Reference</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="tableBody">
@foreach($expenses as $r)
<tr data-search="{{ strtolower(json_encode($r)) }}">
<td>{{ $r->expense_date }}</td>
<td><span class="pill">{{ $r->category }}</span></td>
<td>{{ $r->description }}</td>
<td><b>{{ CrmFormat::money($r->amount) }}</b></td>
<td>{{ $r->payment_method ?: '—' }}</td>
<td>{{ $r->reference ?: '—' }}</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit expense" aria-label="Edit expense" onclick='window.openForm("expenses", @json($r))'><x-action-icon name="edit" /></button>
<form method="POST" action="{{ route('expenses.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete expense" aria-label="Delete expense"><x-action-icon name="delete" /></button>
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
