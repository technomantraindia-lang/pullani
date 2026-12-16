@extends('layouts.app')

@section('title', 'Lead Management | Pullani Holidays CRM 7')
@section('page-title', 'Lead Management')

@section('content')
@php
$leadStatuses = ['New','Contacted','Interested','Quotation Sent','Follow-up','Converted','Lost'];
$statusCounts = collect($leadStatuses)->mapWithKeys(fn($s) => [$s => $leads->where('status', $s)->count()]);
@endphp
<div class="page-hero">
<div>
<span class="hero-badge">Sales Pipeline · Enquiries</span>
<h1>Lead Management</h1>
<div class="muted">Track enquiries, follow-ups and booking conversions</div>
</div>
<div class="actions">
<button type="button" class="btn" onclick="window.openForm('leads')">+ Add Lead</button>
<a href="{{ route('leads.export') }}" class="btn secondary">Export Excel (CSV)</a>
<a href="{{ route('leads.print') }}" target="_blank" rel="noopener" class="btn secondary">Print / Save PDF</a>
</div>
</div>

<div class="stats">
<div class="stat">
<div class="stat-info">
<span class="muted">Total Leads</span>
<strong>{{ $totalLeads }}</strong>
<span class="stat-sub">All recorded enquiries</span>
</div>
<div class="stat-icon tone-navy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Active Enquiries</span>
<strong>{{ $openLeads }}</strong>
<span class="stat-sub">Open pipeline leads</span>
</div>
<div class="stat-icon tone-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Follow-ups Due</span>
<strong>{{ $dueLeads }}</strong>
<span class="stat-sub">Due today or overdue</span>
</div>
<div class="stat-icon tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Hot Leads</span>
<strong>{{ $hotLeads }}</strong>
<span class="stat-sub">High-priority prospects</span>
</div>
<div class="stat-icon tone-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2c1 4-2 6-2 10a4 4 0 0 0 8 0c0-3-2-5-3-7 0 2-1 3-3 3 1-2 1-4 0-6z"/></svg></div>
</div>
</div>

<div class="data-card">
<div class="filter-tabs" id="leadStatusTabs">
<button type="button" class="filter-tab active" data-status="" onclick="window.setLeadTab(this, '')">All <span class="tab-cnt">{{ $totalLeads }}</span></button>
@foreach($leadStatuses as $st)
<button type="button" class="filter-tab" data-status="{{ $st }}" onclick="window.setLeadTab(this, '{{ $st }}')">{{ $st }} <span class="tab-cnt">{{ $statusCounts[$st] }}</span></button>
@endforeach
</div>

<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="leadFilter" placeholder="Search name, mobile, destination, source…" oninput="window.filterLeads()">
</div>
<select id="leadStatusFilter" onchange="window.syncLeadTab(this.value);window.filterLeads()">
<option value="">All statuses</option>
@foreach($leadStatuses as $st)
<option value="{{ $st }}">{{ $st }}</option>
@endforeach
</select>
<select id="leadPriorityFilter" onchange="window.filterLeads()">
<option value="">All priorities</option>
<option value="Hot">Hot</option>
<option value="Warm">Warm</option>
<option value="Cold">Cold</option>
</select>
</div>
<span class="count-pill" id="leadCountPill">{{ $leads->count() }} {{ Str::plural('lead', $leads->count()) }}</span>
</div>

<div id="leadTableArea">
@if($leads->isEmpty())
<div class="empty-box">
<div class="empty-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
</div>
<div><b>No leads found</b></div>
<div class="muted" style="margin:4px 0 16px">Add your first travel enquiry to start tracking follow-ups and conversions.</div>
<button type="button" class="btn small" onclick="window.openForm('leads')">+ Add First Lead</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Customer</th>
<th>Mobile</th>
<th>Destination</th>
<th>Travel date</th>
<th>Source</th>
<th>Status</th>
<th>Priority</th>
<th>Next follow-up</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="leadsTbody">
@foreach($leads as $r)
@php
$statusClass = match($r->status) {
    'New' => 's-new',
    'Contacted' => 's-contacted',
    'Interested' => 's-interested',
    'Quotation Sent' => 's-quotation',
    'Follow-up' => 's-followup',
    'Converted' => 's-converted',
    'Lost' => 's-lost',
    default => '',
};
$prioClass = match($r->priority) {
    'Hot' => 'p-hot',
    'Warm' => 'p-warm',
    'Cold' => 'p-cold',
    default => '',
};
@endphp
<tr data-status="{{ $r->status }}" data-priority="{{ $r->priority }}" data-search="{{ strtolower(json_encode($r)) }}">
<td><b>{{ $r->customer_name }}</b>@if($r->city)<br><small class="muted">{{ $r->city }}</small>@endif</td>
<td>{{ $r->phone }}</td>
<td>{{ $r->destination }}</td>
<td>{{ $r->travel_date ?: '—' }}</td>
<td>{{ $r->lead_source ?: '—' }}</td>
<td><span class="pill {{ $statusClass }}">{{ $r->status }}</span></td>
<td><span class="pill {{ $prioClass }}">{{ $r->priority ?: '—' }}</span></td>
<td>{{ $r->next_follow_up ?: '—' }}</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit lead" aria-label="Edit lead" onclick='window.openForm("leads", @json($r))'><x-action-icon name="edit" /></button>
@if($r->status !== 'Converted')
<form method="POST" action="{{ route('leads.convert', $r) }}" onsubmit="return confirm('Convert this lead into a customer and a new booking?')">
@csrf
<button type="submit" class="btn small">Convert</button>
</form>
@endif
<form method="POST" action="{{ route('leads.destroy', $r) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete lead" aria-label="Delete lead"><x-action-icon name="delete" /></button>
</form>
@if($r->status !== 'Converted')
<form method="POST" action="{{ route('leads.status', $r) }}">
@csrf
@method('PATCH')
<select name="status" class="status-select" aria-label="Change lead status" onchange="this.form.submit()">
@foreach(['New','Contacted','Interested','Quotation Sent','Follow-up','Lost'] as $st)
<option value="{{ $st }}" {{ $r->status === $st ? 'selected' : '' }}>{{ $st }}</option>
@endforeach
</select>
</form>
@endif
</div>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="leadsTbody"></div>
@endif
</div>
</div>
@endsection

@push('scripts')
@include('partials.crm-modals')
<script>
window.setLeadTab = (btn, status) => {
  document.querySelectorAll('#leadStatusTabs .filter-tab').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  if ($('leadStatusFilter')) $('leadStatusFilter').value = status;
  window.filterLeads();
};
window.syncLeadTab = status => {
  document.querySelectorAll('#leadStatusTabs .filter-tab').forEach(b => {
    b.classList.toggle('active', b.dataset.status === status);
  });
};
window.filterLeads = () => {
  const q = ($('leadFilter')?.value || '').trim().toLowerCase();
  const st = $('leadStatusFilter')?.value || '';
  const pr = $('leadPriorityFilter')?.value || '';
  const tbody = $('leadsTbody');
  if (!tbody) return;
  let visible = 0;
  tbody.querySelectorAll('tr').forEach(tr => {
    const okStatus = !st || tr.dataset.status === st;
    const okPriority = !pr || tr.dataset.priority === pr;
    const okSearch = !q || tr.dataset.search.includes(q);
    const show = okStatus && okPriority && okSearch;
    tr.dataset.filteredOut = show ? '0' : '1';
    if (show) visible++;
  });
  if ($('leadCountPill')) $('leadCountPill').textContent = visible + ' ' + (visible === 1 ? 'lead' : 'leads');
  window.renderTablePage('leadsTbody', 1, 10);
};
</script>
@endpush
