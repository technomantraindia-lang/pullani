@extends('layouts.app')

@section('title', 'Vendor Ledger | Pullani Holidays CRM 7')
@section('page-title', 'Vendor Ledger')

@section('content')
@use('App\Support\CrmFormat')
@php
$waUrl = null;
if ($vendor) {
    $waText = "Dear {$vendor->vendor_name},\n\nPlease find your latest vendor ledger from Pullani Holidays attached.\nTotal payments (debit): ".CrmFormat::money($debit)."\nTotal purchases (credit): ".CrmFormat::money($credit)."\nClosing payable: ".CrmFormat::money($closing)."\n\nRegards, Pullani Holidays";
    $waUrl = CrmFormat::whatsappUrl($vendor->phone, $waText);
}
@endphp
<div class="page-hero">
<div>
<h1>Vendor Ledger</h1>
<div class="muted">Select a vendor to view and print only that vendor’s transactions.</div>
</div>
<div class="actions">
<a href="{{ route('vendor-ledger.index', array_filter(['vendor' => $selectedId])) }}" class="btn secondary">Refresh</a>
@if(!empty($rows))
<a href="{{ route('vendor-ledger.print', array_filter(['vendor' => $selectedId])) }}" target="_blank" rel="noopener" class="btn">Print / Save PDF</a>
@else
<button type="button" class="btn" onclick="alert('There are no transactions to print for this selection.')">Print / Save PDF</button>
@endif
@if($vendor)
@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn secondary" onclick="alert('WhatsApp opened. Save the selected vendor ledger as PDF, attach it in the chat and press Send.')">WhatsApp Vendor Ledger</a>
@else
<button type="button" class="btn secondary" onclick="alert('This vendor has no valid phone number saved.')">WhatsApp Vendor Ledger</button>
@endif
@else
<button type="button" class="btn secondary" disabled>WhatsApp Vendor Ledger</button>
@endif
</div>
</div>

<div class="selector-card">
<div class="selector-box">
<label for="vendorLedgerSelect">Select Vendor Account</label>
<select class="search" id="vendorLedgerSelect" onchange="window.location='{{ route('vendor-ledger.index') }}'+(this.value?'?vendor='+encodeURIComponent(this.value):'')">
<option value="">All vendors</option>
@foreach($vendors as $v)
<option value="{{ $v->id }}" {{ $v->id === $selectedId ? 'selected' : '' }}>{{ $v->vendor_name ?: 'Unnamed vendor' }}</option>
@endforeach
</select>
</div>
<div class="profile-strip">
<div class="profile-avatar">{{ $vendor ? strtoupper(substr($vendor->vendor_name, 0, 1)) : 'V' }}</div>
<div class="profile-meta">
<b>{{ $vendor ? $vendor->vendor_name : 'All Vendors Combined' }}</b>
<span>{{ $vendor ? ($vendor->phone ?: 'No phone') : $vendors->count().' active vendors' }}</span>
</div>
@if($selectedId !== '')
<a href="{{ route('vendor-ledger.index') }}" class="btn secondary small">Show All</a>
@endif
</div>
</div>

<div id="vendorLedgerResults">
<div class="stats">
<div class="stat">
<div class="stat-info">
<span class="muted">{{ $selectedId !== '' ? 'Vendor' : 'Vendors' }}</span>
<strong style="{{ $selectedId !== '' ? 'font-size:18px' : '' }}">{{ $selectedId !== '' ? ($vendor?->vendor_name ?? ($rows[0]['vendor_name'] ?? 'Selected vendor')) : $vendors->count() }}</strong>
<span class="stat-sub">Supplier account</span>
</div>
<div class="stat-icon tone-navy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Total Debit (Payments)</span>
<strong>{{ CrmFormat::money($debit) }}</strong>
<span class="stat-sub">Paid to vendor</span>
</div>
<div class="stat-icon tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Total Credit (Purchases)</span>
<strong>{{ CrmFormat::money($credit) }}</strong>
<span class="stat-sub">Package / service costs</span>
</div>
<div class="stat-icon tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg></div>
</div>
<div class="stat">
<div class="stat-info">
<span class="muted">Closing Payable</span>
<strong>{{ CrmFormat::money($closing) }}</strong>
<span class="stat-sub">Net payable balance</span>
</div>
<div class="stat-icon tone-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg></div>
</div>
</div>

<div class="data-card">
@if(empty($rows))
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></div>
<div><b>No vendor transactions found</b></div>
<div class="muted" style="margin:4px 0 14px">Add vendor purchases or vendor payments to view the ledger statement.</div>
<a href="{{ route('vendor-transactions.index') }}" class="btn small">Go to Vendor Transactions</a>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Vendor</th>
<th>Date</th>
<th>Type</th>
<th>Reference</th>
<th>Description</th>
<th class="right">Debit</th>
<th class="right">Credit</th>
<th class="right">Payable balance</th>
</tr>
</thead>
<tbody id="vendorLedgerBody">
@foreach($rows as $r)
<tr>
<td><b>{{ $r['vendor_name'] }}</b></td>
<td>{{ CrmFormat::fmtDate($r['transaction_date']) }}</td>
<td><span class="pill {{ $r['debit'] > 0 ? 's-confirmed' : 's-quotation' }}">{{ $r['transaction_type'] }}</span></td>
<td>{{ $r['reference'] ?? '—' }}</td>
<td>{{ $r['description'] ?? '—' }}</td>
<td class="right amt-credit">{{ CrmFormat::money($r['debit']) }}</td>
<td class="right amt-debit">{{ CrmFormat::money($r['credit']) }}</td>
<td class="right"><b>{{ CrmFormat::money($r['balance_payable']) }}</b></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="vendorLedgerBody"></div>
@endif
</div>
</div>
@endsection
