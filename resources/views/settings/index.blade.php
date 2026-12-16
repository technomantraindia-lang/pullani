@extends('layouts.app')

@section('title', 'GST & Invoice Settings | Pullani Holidays CRM 7')
@section('page-title', 'GST & Invoice Settings')

@section('content')
<div class="page-hero">
<div>
<h1>GST &amp; Invoice Settings</h1>
<div class="muted">Seller details used on invoice printouts. Access is restricted by your CRM permissions.</div>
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
<span>Include seller GSTIN and state registration details on invoice settings.</span>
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
<div><b>GSTIN:</b> {{ $tax->seller_gstin ?: 'Not configured' }}</div>
<div><b>Place of Supply / State:</b> {{ $tax->seller_state ?: 'Maharashtra' }} ({{ $tax->seller_state_code ?: '27' }})</div>
</div>
<div class="tool-note" style="margin-bottom:0">
<b>Important:</b> GST tax split is displayed only when the applicable GST rate and place-of-supply treatment are confirmed. The database invoice table stores the invoice total; consult your accountant before issuing a tax invoice.
</div>
</div>
</div>
</div>
@endsection
