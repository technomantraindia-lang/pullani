@extends('layouts.app')

@section('title', 'GST & Invoice Settings | Pullani Holidays CRM 7')
@section('page-title', 'GST & Invoice Settings')

@section('content')
@php
$defaultRule = $gstRules->firstWhere('is_default', true);
@endphp
<div class="page-hero">
<div>
<h1>GST &amp; Invoice Settings</h1>
<div class="muted">Configure seller GST details and reusable GST tax rules for invoices.</div>
</div>
<span class="pill {{ $tax->gst_enabled ? 's-confirmed' : 'p-cold' }}">
GST Invoicing: {{ $tax->gst_enabled ? 'Enabled' : 'Disabled' }}
</span>
</div>

<div class="settings-grid">
<div class="panel" style="margin:0">
<div class="panel-head">
<h2>Seller &amp; Tax Configuration</h2>
<span class="pill">Invoice Metadata</span>
</div>

<form id="taxForm" method="POST" action="{{ route('settings.update') }}">
@csrf
<label class="toggle-row" for="gst_enabled">
<div>
<b>Enable GST invoices</b>
<span>Automatically apply the default GST rule when creating new invoices and print GST split.</span>
</div>
<span class="switch">
<input type="checkbox" id="gst_enabled" name="gst_enabled" value="1" {{ old('gst_enabled', $tax->gst_enabled) ? 'checked' : '' }}>
<span class="switch-slider"></span>
</span>
</label>

<div class="formgrid-3">
<div class="field">
<label for="seller_gstin">Seller GSTIN</label>
<input id="seller_gstin" name="seller_gstin" value="{{ old('seller_gstin', $tax->seller_gstin ?? '') }}" placeholder="e.g. 27ABCDE1234F1Z5">
</div>
<div class="field">
<label for="seller_state">Seller state</label>
<input id="seller_state" name="seller_state" value="{{ old('seller_state', $tax->seller_state ?? 'Maharashtra') }}" placeholder="e.g. Maharashtra">
</div>
<div class="field">
<label for="seller_state_code">State code</label>
<input id="seller_state_code" name="seller_state_code" value="{{ old('seller_state_code', $tax->seller_state_code ?? '27') }}" placeholder="e.g. 27">
</div>
</div>

<div class="card-foot">
<button type="submit" class="btn">Save settings</button>
</div>
<div id="taxMsg"></div>
</form>
</div>

<div style="display:flex;flex-direction:column;gap:16px">
<div class="panel" style="margin:0">
<div class="panel-head">
<h2>Active Seller Summary</h2>
</div>
<div class="preview-box">
<div><b>Company:</b> PULLANI HOLIDAYS</div>
<div><b>GST Status:</b> {{ $tax->gst_enabled ? 'Enabled' : 'Disabled' }}</div>
<div><b>Default GST Rule:</b> {{ $defaultRule ? "{$defaultRule->name} ({$defaultRule->rate}%)" : 'None configured' }}</div>
<div><b>GSTIN:</b> {{ $tax->seller_gstin ?: 'Not configured' }}</div>
<div><b>Place of Supply / State:</b> {{ $tax->seller_state ?: 'Maharashtra' }} ({{ $tax->seller_state_code ?: '27' }})</div>
</div>
<div class="tool-note" style="margin-bottom:0">
<b>How GST Rules Work:</b> Add your tax rules below (e.g. 5% Tour Package, 12% Hotel, 18% Service Fee). Any new invoice will automatically add the default rule&apos;s GST % on top of the base invoice amount (or you can pick any rule directly inside the invoice form).
</div>
</div>

<div class="panel" style="margin:0">
<div class="panel-head">
<h2>Full Account Backup (Excel)</h2>
<span class="pill s-confirmed">.xlsx</span>
</div>
<div class="muted" style="font-size:13px;margin-bottom:12px">
Download a complete 21-sheet backup of your entire CRM account in Microsoft Excel (<b>.xlsx</b>) format — covering Leads, Customers, Bookings, Payments, Invoices &amp; Line Items, Packages, Vendors, Vendor Transactions &amp; Payments, Expenses, Customer Ledger, Vendor Ledger, All Accounts Ledger, Outstanding Reports, Income &amp; Expenses, Employee Accounts &amp; GST Rules.
</div>
<a href="{{ route('backup.excel') }}" class="btn" style="width:100%;justify-content:center">
<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
Download Full Excel Backup (.xlsx)
</a>
</div>
</div>
</div>

<div class="panel" style="margin-top:18px">
<div class="panel-head">
<h2>GST Tax Rules</h2>
<div class="actions">
<span class="count-pill">{{ $gstRules->count() }} {{ Str::plural('rule', $gstRules->count()) }}</span>
@if($defaultRule)
<form method="POST" action="{{ route('settings.gst-rules.apply-existing') }}" onsubmit="return confirm('Apply {{ $defaultRule->name }} ({{ $defaultRule->rate }}%) to all existing invoices that currently have No GST?')">
@csrf
<button type="submit" class="btn secondary small">Apply Default GST to Existing Invoices</button>
</form>
@endif
</div>
</div>

<form method="POST" action="{{ route('settings.gst-rules.store') }}" style="margin-bottom:16px">
@csrf
<div class="formgrid-3" style="align-items:end">
<div class="field">
<label for="rule_name">Rule Name <span class="req-star">*</span></label>
<input id="rule_name" name="name" required placeholder="e.g. Tour Package GST">
</div>
<div class="field">
<label for="rule_rate">GST Rate (%) <span class="req-star">*</span></label>
<input id="rule_rate" name="rate" type="number" min="0" max="100" step="0.01" required placeholder="e.g. 5">
</div>
<div class="field">
<label for="rule_sac">SAC / HSN Code</label>
<input id="rule_sac" name="hsn_sac" placeholder="e.g. 998552">
</div>
</div>
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:10px">
<label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--navy);cursor:pointer">
<input type="checkbox" name="is_default" value="1" {{ $gstRules->isEmpty() ? 'checked' : '' }} style="width:auto">
Set as default GST rule for new invoices
</label>
<button type="submit" class="btn small">+ Add GST Rule</button>
</div>
</form>

@if($gstRules->isEmpty())
<div class="empty-box" style="padding:26px 16px">
<div><b>No GST rules added yet</b></div>
<div class="muted" style="margin-top:4px">Create your first GST rule above (for example: Tour Package 5%, Hotel 12%, or Service 18%) to apply GST automatically on invoices.</div>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Rule Name</th>
<th>GST Rate</th>
<th>SAC / HSN</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
@foreach($gstRules as $rule)
<tr>
<td><b>{{ $rule->name }}</b></td>
<td><span class="pill s-confirmed">{{ number_format($rule->rate, $rule->rate == (int) $rule->rate ? 0 : 2) }}%</span></td>
<td>{{ $rule->hsn_sac ?: '—' }}</td>
<td>
@if($rule->is_default)
<span class="pill s-settled">Default Rule</span>
@else
<span class="pill p-cold">Active</span>
@endif
</td>
<td>
<div class="actions">
@unless($rule->is_default)
<form method="POST" action="{{ route('settings.gst-rules.default', $rule) }}">
@csrf
@method('PATCH')
<button type="submit" class="btn secondary small">Set Default</button>
</form>
@endunless
<form method="POST" action="{{ route('settings.gst-rules.destroy', $rule) }}" onsubmit="return confirm('Delete GST rule {{ $rule->name }}?')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete rule" aria-label="Delete rule"><x-action-icon name="delete" /></button>
</form>
</div>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
@endif
</div>
@endsection
