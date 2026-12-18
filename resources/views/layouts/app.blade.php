<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Pullani Holidays | CRM 7')</title>
@include('partials.favicon')
<link rel="stylesheet" href="{{ asset('css/crm.css') }}?v={{ filemtime(public_path('css/crm.css')) }}">
</head>
<body>
@php
$user = auth()->user();
$isAdmin = (bool) ($user?->isAdmin());
$initial = strtoupper(substr((string) ($user->name ?: $user->email ?: 'U'), 0, 1));
@endphp
<div id="appView" class="app">
<div class="mobile-backdrop" onclick="window.closeMobileNav()"></div>
<aside id="appSidebar">
<div class="sidebar-brand-row">
<div class="brand">
<img class="brand-logo sidebar-logo" src="{{ asset('images/pullani-logo.png') }}" alt="Pullani Holidays">
<small>CRM 7 · CENTRAL MANAGEMENT</small>
</div>
<button type="button" class="sidebar-close-btn" onclick="window.closeMobileNav()" aria-label="Close menu">&times;</button>
</div>

<nav class="nav" id="nav">
<div class="nav-section">Overview</div>
<a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg></span>
<span>Dashboard</span>
</a>

<div class="nav-section">Sales &amp; CRM</div>
<a href="{{ route('leads.index') }}" class="{{ request()->routeIs('leads.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg></span>
<span>Lead Management</span>
</a>
<a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
<span>Customers</span>
</a>
<a href="{{ route('bookings.index') }}" class="{{ request()->routeIs('bookings.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
<span>Bookings</span>
</a>
<a href="{{ route('payments.index') }}" class="{{ request()->routeIs('payments.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></span>
<span>Payments</span>
</a>
<a href="{{ route('communications.index') }}" class="{{ request()->routeIs('communications.*', 'customer-checklist.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
<span>Customer Communication</span>
</a>
<a href="{{ route('invoices.index') }}" class="{{ request()->routeIs('invoices.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg></span>
<span>Invoices</span>
</a>
<a href="{{ route('packages.index') }}" class="{{ request()->routeIs('packages.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg></span>
<span>Packages</span>
</a>

@if($isAdmin)
@php
$vendorNavActive = request()->routeIs('vendors.*', 'vendor-transactions.*', 'vendor-payments.*', 'expenses.*');
@endphp
<div class="nav-group">
<button type="button" class="nav-group-toggle {{ $vendorNavActive ? 'is-open has-active' : '' }}" aria-expanded="{{ $vendorNavActive ? 'true' : 'false' }}" aria-controls="vendorsNavSubmenu" onclick="window.toggleNavGroup('vendorsNavSubmenu', this)">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg></span>
<span class="nav-group-label">Vendors &amp; Expenses</span>
<svg class="nav-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
</button>
<div id="vendorsNavSubmenu" class="nav-submenu {{ $vendorNavActive ? 'open' : '' }}">
<a href="{{ route('vendors.index') }}" class="{{ request()->routeIs('vendors.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg></span>
<span>Vendors</span>
</a>
<a href="{{ route('vendor-transactions.index') }}" class="{{ request()->routeIs('vendor-transactions.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3l4 4-4 4"/><path d="M3 7h18"/><path d="M7 21l-4-4 4-4"/><path d="M21 17H3"/></svg></span>
<span>Vendor Transactions</span>
</a>
<a href="{{ route('vendor-payments.index') }}" class="{{ request()->routeIs('vendor-payments.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
<span>Vendor Payments</span>
</a>
<a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 2v20l3-2 3 2 3-2 3 2 4-2V2l-4 2-3-2-3 2-3-2-4 2z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span>
<span>Expenses</span>
</a>
</div>
</div>

@php
$ledgerNavActive = request()->routeIs('customer-ledger.*', 'vendor-ledger.*', 'outstanding.*', 'income-expense.*', 'profit-loss.*');
@endphp
<div class="nav-group">
<button type="button" class="nav-group-toggle {{ $ledgerNavActive ? 'is-open has-active' : '' }}" aria-expanded="{{ $ledgerNavActive ? 'true' : 'false' }}" aria-controls="ledgersNavSubmenu" onclick="window.toggleNavGroup('ledgersNavSubmenu', this)">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></span>
<span class="nav-group-label">Ledgers &amp; Reports</span>
<svg class="nav-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
</button>
<div id="ledgersNavSubmenu" class="nav-submenu {{ $ledgerNavActive ? 'open' : '' }}">
<a href="{{ route('customer-ledger.index') }}" class="{{ request()->routeIs('customer-ledger.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></span>
<span>Customer Ledger</span>
</a>
<a href="{{ route('vendor-ledger.index') }}" class="{{ request()->routeIs('vendor-ledger.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></span>
<span>Vendor Ledger</span>
</a>
<a href="{{ route('outstanding.index') }}" class="{{ request()->routeIs('outstanding.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></span>
<span>Outstanding</span>
</a>
<a href="{{ route('income-expense.index') }}" class="{{ request()->routeIs('income-expense.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg></span>
<span>Income &amp; Expenses</span>
</a>
<a href="{{ route('profit-loss.index') }}" class="{{ request()->routeIs('profit-loss.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></span>
<span>Profit &amp; Loss</span>
</a>
</div>
</div>

<div class="nav-section">System</div>
<a href="{{ route('employees.index') }}" class="{{ request()->routeIs('employees.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
<span>Employee Accounts</span>
</a>
<a href="{{ route('settings.index') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></span>
<span>GST Settings</span>
</a>
<a href="{{ route('backup.index') }}" class="{{ request()->routeIs('backup.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg></span>
<span>Full Excel Backup</span>
</a>
<a href="{{ route('admin-profile.show') }}" class="{{ request()->routeIs('admin-profile.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
<span>Admin Profile</span>
</a>
@else
<div class="nav-section">Ledgers</div>
<a href="{{ route('customer-ledger.index') }}" class="{{ request()->routeIs('customer-ledger.*') ? 'active' : '' }}">
<span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></span>
<span>Customer Ledger</span>
</a>
@endif
</nav>
</aside>
<main>
<header class="top">
<div class="topbar-left">
<button type="button" class="topbar-toggle" onclick="window.toggleSidebar()" title="Toggle sidebar" aria-label="Toggle sidebar">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
</button>
<b id="pageTitle">@yield('page-title', 'Pullani Holidays CRM 7')</b>
</div>

<div class="topbar-search">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input type="text" id="globalSearchInput" placeholder="Search leads, customers, bookings..." autocomplete="off">
<div id="globalSearchResults" class="topbar-search-results hidden"></div>
</div>

<div class="topbar-right">
<button type="button" class="mobile-search-btn" onclick="window.toggleMobileSearch()" title="Search" aria-label="Search">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
</button>
<span class="topbar-date">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
<span>{{ now()->timezone('Asia/Kolkata')->format('D, d M Y') }}</span>
</span>

<div class="user-menu-wrap">
<button type="button" class="topbar-user-btn" id="userMenuBtn">
<span class="topbar-user-av">{{ $initial }}</span>
<span class="topbar-user-name">{{ $user->name ?: 'Pullani Admin' }}</span>
<svg class="topbar-user-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
</button>
<div id="userDropdown" class="user-dropdown hidden">
<div class="user-dropdown-head">
<div class="ud-title-row">
<b>{{ $user->name ?: 'Pullani Admin' }}</b>
<span class="pill s-new">{{ ucfirst($user->role ?? 'admin') }}</span>
</div>
<small>{{ $user->email }}</small>
</div>
@if($isAdmin)
<a href="{{ route('admin-profile.show') }}">
<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
<span>Admin Profile &amp; Password</span>
</a>
@endif
<form method="POST" action="{{ route('logout') }}" style="margin:0">
@csrf
<button type="submit" id="logoutBtn" class="logout-item">
<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
<span>Sign out</span>
</button>
</form>
</div>
</div>
</div>
</header>

<div id="mobileSearchBar" class="mobile-search-bar">
<div class="topbar-search" style="display:block;max-width:none">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input type="text" id="mobileSearchInput" placeholder="Search leads, customers, bookings..." autocomplete="off">
<div id="mobileSearchResults" class="topbar-search-results hidden"></div>
</div>
</div>

<div class="content" id="content">
@if(session('success'))
<div class="msg ok">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="msg err">{{ session('error') }}</div>
@endif
@if($errors->any())
<div class="msg err">{{ $errors->first() }}</div>
@endif
@yield('content')
</div>
</main>
</div>

<div id="modal" class="modal hidden" onclick="if(event.target===this)window.closeForm()">
<section class="modalbox" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
<div class="modalhead">
<div class="modalhead-left">
<div class="modalhead-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
</div>
<div>
<h2 id="modalTitle">Edit</h2>
<div class="modalhead-sub" id="modalSubtitle">Enter record details and save</div>
</div>
</div>
<button type="button" class="modal-close" id="closeModal" aria-label="Close modal">&times;</button>
</div>
<div id="modalBody"></div>
</section>
</div>

<div id="refAlertPopup" class="modal hidden" style="z-index:9999;background:rgba(15,23,42,.58)" onclick="if(event.target===this)window.closeDuplicateRefPopup()">
  <section class="modalbox" role="alertdialog" aria-modal="true" aria-labelledby="refAlertTitle" style="max-width:440px;padding:0;overflow:hidden;border-top:4px solid #dc2626">
    <div style="padding:22px 24px 16px;display:flex;align-items:flex-start;gap:14px">
      <div style="width:44px;height:44px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;color:#dc2626;display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
      </div>
      <div style="flex:1;min-width:0">
        <h3 id="refAlertTitle" style="margin:0;font-size:16.5px;font-weight:800;color:#0f253d">Duplicate Transaction Reference</h3>
        <p id="refAlertMessage" style="margin:6px 0 0;font-size:13.5px;line-height:1.45;color:#334155">This Transaction Reference number is already used. Please change it.</p>
        <div id="refAlertDetail" class="hidden" style="margin-top:10px;padding:8px 11px;border-radius:9px;background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;font-size:12px;font-weight:700"></div>
      </div>
    </div>
    <div style="padding:12px 24px 18px;display:flex;justify-content:flex-end;background:#f8fafc;border-top:1px solid #e2e8f0">
      <button type="button" id="refAlertOkBtn" class="btn" onclick="window.closeDuplicateRefPopup()" style="background:#dc2626">OK, Change Number</button>
    </div>
  </section>
</div>

<script>
window.$ = id => document.getElementById(id);
window.esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
window.money = n => '₹' + Number(n || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
window.today = () => new Date().toISOString().slice(0, 10);
window.openModal = (title, html, subtitle = 'Fill in the details below and save') => {
  $('modalTitle').textContent = title;
  if ($('modalSubtitle')) $('modalSubtitle').textContent = subtitle;
  $('modalBody').innerHTML = html;
  $('modal').classList.remove('hidden');
};
window.closeForm = () => $('modal').classList.add('hidden');
$('closeModal').onclick = window.closeForm;
window._refPopupFocusTarget = null;
window.showDuplicateRefPopup = (message, detail = '', focusInput = null) => {
  const popup = $('refAlertPopup');
  if (!popup) {
    alert(message || 'This Transaction Reference number is already used. Please change it.');
    return;
  }
  $('refAlertMessage').textContent = message || 'This Transaction Reference number is already used. Please change it.';
  const detailEl = $('refAlertDetail');
  if (detail) {
    detailEl.textContent = detail;
    detailEl.classList.remove('hidden');
  } else {
    detailEl.textContent = '';
    detailEl.classList.add('hidden');
  }
  window._refPopupFocusTarget = focusInput;
  popup.classList.remove('hidden');
  setTimeout(() => $('refAlertOkBtn')?.focus(), 40);
};
window.closeDuplicateRefPopup = () => {
  const popup = $('refAlertPopup');
  if (popup) popup.classList.add('hidden');
  const target = window._refPopupFocusTarget;
  window._refPopupFocusTarget = null;
  if (target && typeof target.focus === 'function') {
    target.focus();
    if (typeof target.select === 'function') target.select();
  }
};
document.addEventListener('keydown', e => {
  if (e.key === 'Escape' && $('refAlertPopup') && !$('refAlertPopup').classList.contains('hidden')) {
    window.closeDuplicateRefPopup();
    return;
  }
  if (e.key === 'Escape' && !$('modal').classList.contains('hidden')) window.closeForm();
});
window.TABLE_PAGES = {};
window.renderTablePage = (tbodyId, page = 1, perPage = 10) => {
  const tbody = $(tbodyId);
  if (!tbody) return;
  const rows = Array.from(tbody.querySelectorAll('tr'));
  const matching = rows.filter(tr => tr.dataset.filteredOut !== '1');
  const total = matching.length;
  const totalPages = Math.max(1, Math.ceil(total / perPage));
  const current = Math.min(Math.max(1, page), totalPages);
  window.TABLE_PAGES[tbodyId] = current;

  const start = (current - 1) * perPage;
  const end = start + perPage;

  rows.forEach(tr => tr.classList.add('hidden'));
  matching.forEach((tr, idx) => {
    if (idx >= start && idx < end) tr.classList.remove('hidden');
  });

  const pager = document.querySelector(`.table-pager[data-pager-for="${tbodyId}"]`);
  if (!pager) return;

  const from = total === 0 ? 0 : start + 1;
  const to = Math.min(end, total);

  let btns = `<button type="button" class="pager-btn" ${current <= 1 ? 'disabled' : ''} onclick="window.renderTablePage('${tbodyId}', ${current - 1}, ${perPage})">&larr; Prev</button>`;
  for (let p = 1; p <= totalPages; p++) {
    if (totalPages > 7 && p !== 1 && p !== totalPages && Math.abs(p - current) > 1) {
      if (p === 2 || p === totalPages - 1) btns += `<span class="muted" style="padding:0 4px">…</span>`;
      continue;
    }
    btns += `<button type="button" class="pager-btn ${p === current ? 'active' : ''}" onclick="window.renderTablePage('${tbodyId}', ${p}, ${perPage})">${p}</button>`;
  }
  btns += `<button type="button" class="pager-btn" ${current >= totalPages ? 'disabled' : ''} onclick="window.renderTablePage('${tbodyId}', ${current + 1}, ${perPage})">Next &rarr;</button>`;

  pager.innerHTML = `<div class="pager-info">Showing <b>${from}–${to}</b> of <b>${total}</b> entries (10 per page)</div><div class="pager-btns">${btns}</div>`;
};

window.filterTableRows = (inputId, tbodyId) => {
  const q = ($ (inputId)?.value || '').trim().toLowerCase();
  const tbody = $(tbodyId);
  if (!tbody) return;
  tbody.querySelectorAll('tr[data-search]').forEach(tr => {
    tr.dataset.filteredOut = (q !== '' && !tr.dataset.search.includes(q)) ? '1' : '0';
  });
  window.renderTablePage(tbodyId, 1, 10);
};

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.table-pager[data-pager-for]').forEach(el => {
    window.renderTablePage(el.dataset.pagerFor, 1, 10);
  });
});

// Responsive sidebar drawer & desktop collapse
window.toggleSidebar = () => {
  const app = $('appView');
  if (!app) return;
  if (window.innerWidth <= 920) {
    app.classList.toggle('mobile-nav-open');
  } else {
    app.classList.toggle('sidebar-collapsed');
  }
};
window.closeMobileNav = () => $('appView')?.classList.remove('mobile-nav-open');
window.toggleMobileSearch = () => {
  const bar = $('mobileSearchBar');
  if (!bar) return;
  bar.classList.toggle('open');
  if (bar.classList.contains('open')) $('mobileSearchInput')?.focus();
};

// Close mobile drawer when clicking any nav link
document.querySelectorAll('#nav a').forEach(a => {
  a.addEventListener('click', () => {
    if (window.innerWidth <= 920) window.closeMobileNav();
  });
});

window.toggleNavGroup = (submenuId, btn) => {
  const submenu = $(submenuId);
  if (!submenu) return;
  const open = !submenu.classList.contains('open');

  document.querySelectorAll('.nav-submenu.open').forEach(el => {
    if (el.id !== submenuId) el.classList.remove('open');
  });
  document.querySelectorAll('.nav-group-toggle.is-open').forEach(b => {
    if (b !== btn) {
      b.classList.remove('is-open');
      b.setAttribute('aria-expanded', 'false');
    }
  });

  submenu.classList.toggle('open', open);
  if (btn) {
    btn.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
};

try {
  localStorage.removeItem('crm_nav_vendorsNavSubmenu');
  localStorage.removeItem('crm_nav_ledgersNavSubmenu');
} catch (e) {}

// User dropdown toggle
const userMenuBtn = $('userMenuBtn');
const userDropdown = $('userDropdown');
if (userMenuBtn && userDropdown) {
  userMenuBtn.addEventListener('click', e => {
    e.stopPropagation();
    userDropdown.classList.toggle('hidden');
  });
  document.addEventListener('click', e => {
    if (!userDropdown.contains(e.target) && e.target !== userMenuBtn) {
      userDropdown.classList.add('hidden');
    }
  });
}

// Global quick search (desktop + mobile)
function bindGlobalSearch(inputId, resultsId) {
  const gsInput = $(inputId);
  const gsResults = $(resultsId);
  let gsTimer = null;
  if (!gsInput || !gsResults) return;
  gsInput.addEventListener('input', () => {
    clearTimeout(gsTimer);
    const q = gsInput.value.trim();
    if (!q) { gsResults.classList.add('hidden'); gsResults.innerHTML = ''; return; }
    gsTimer = setTimeout(async () => {
      try {
        const res = await fetch(`{{ route('global.search') }}?q=${encodeURIComponent(q)}`, {headers: {'Accept': 'application/json'}});
        const data = await res.json();
        if (!data.items?.length) {
          gsResults.innerHTML = '<div class="topbar-search-item"><small>No matching leads, customers or bookings</small></div>';
        } else {
          gsResults.innerHTML = data.items.map(it => `
            <a href="${esc(it.url)}" class="topbar-search-item">
              <div><b>${esc(it.title)}</b><small>${esc(it.sub)}</small></div>
              <span class="pill">${esc(it.type)}</span>
            </a>
          `).join('');
        }
        gsResults.classList.remove('hidden');
      } catch (e) {}
    }, 220);
  });
  document.addEventListener('click', e => {
    if (!gsResults.contains(e.target) && e.target !== gsInput) gsResults.classList.add('hidden');
  });
}
bindGlobalSearch('globalSearchInput', 'globalSearchResults');
bindGlobalSearch('mobileSearchInput', 'mobileSearchResults');
@if(session('duplicate_ref_popup'))
document.addEventListener('DOMContentLoaded', () => {
  const popupData = @json(session('duplicate_ref_popup'));
  window.showDuplicateRefPopup(popupData?.message, popupData?.detail || '');
});
@endif
</script>
@stack('scripts')
</body>
</html>
