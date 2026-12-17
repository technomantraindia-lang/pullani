@extends('layouts.app')

@section('title', 'Employee Dashboard | Pullani Holidays CRM 7')
@section('page-title', 'Employee Dashboard')

@section('content')
@use('App\Support\CrmFormat')

@php
$displayName = ucwords(trim((string) (auth()->user()->name ?: 'Team Member')));
$maxTrend = max(5, ...$trendCounts);
$w = 620;
$h = 185;
$padLeft = 32;
$padRight = 22;
$padTop = 16;
$padBottom = 28;
$usableW = $w - $padLeft - $padRight;
$usableH = $h - $padTop - $padBottom;
$points = [];
$countN = count($trendCounts);
foreach ($trendCounts as $idx => $cnt) {
    $x = $countN > 1 ? $padLeft + ($idx * ($usableW / ($countN - 1))) : ($w / 2);
    $y = $padTop + $usableH - (($cnt / $maxTrend) * $usableH);
    $points[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $trendLabels[$idx], 'val' => $cnt];
}
$lineD = '';
$areaD = '';
if (!empty($points)) {
    $lineD = 'M '.$points[0]['x'].' '.$points[0]['y'];
    for ($i = 1; $i < count($points); $i++) {
        $prev = $points[$i - 1];
        $curr = $points[$i];
        $cx = round(($prev['x'] + $curr['x']) / 2, 1);
        $lineD .= " C {$cx} {$prev['y']}, {$cx} {$curr['y']}, {$curr['x']} {$curr['y']}";
    }
    $baseY = $padTop + $usableH;
    $last = $points[count($points) - 1];
    $areaD = $lineD." L {$last['x']} {$baseY} L {$points[0]['x']} {$baseY} Z";
}

$r = 54;
$circ = 2 * pi() * $r;
$donutTotal = max(1, array_sum($statusCounts));
$statusPalette = [
    ['key' => 'Confirmed', 'label' => 'Confirmed', 'color' => '#22c55e', 'count' => $statusCounts['Confirmed']],
    ['key' => 'Enquiry', 'label' => 'Enquiry', 'color' => '#3b82f6', 'count' => $statusCounts['Enquiry']],
    ['key' => 'On Tour', 'label' => 'On Tour', 'color' => '#6366f1', 'count' => $statusCounts['On Tour']],
    ['key' => 'Completed', 'label' => 'Completed', 'color' => '#f59e0b', 'count' => $statusCounts['Completed']],
    ['key' => 'Cancelled', 'label' => 'Cancelled', 'color' => '#ef4444', 'count' => $statusCounts['Cancelled']],
];
$offset = 0;
@endphp

<!-- Employee Hero Banner -->
<section class="travel-hero">
<div class="travel-hero-content">
<div style="display:inline-flex;align-items:center;gap:8px;padding:4px 12px;border-radius:999px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);font-size:11.5px;font-weight:700;letter-spacing:.4px;color:#fde68a;margin-bottom:10px;text-transform:uppercase">
Sales &amp; CRM Workspace &middot; {{ $dueLeadsCount }} {{ Str::plural('Follow-up', $dueLeadsCount) }} Due
</div>
<h1>Welcome back,<br>{{ $displayName }}</h1>
<p>Track enquiries, convert bookings, manage flight schedules and stay on top of customer ledgers.</p>
<div class="travel-hero-actions">
<button type="button" class="btn pill-btn" onclick="window.openForm('bookings', null, '{{ route('dashboard') }}')">+ New Booking</button>
<button type="button" class="btn ghost pill-btn" onclick="window.openForm('leads', null, '{{ route('dashboard') }}')">+ Add Lead</button>
</div>
</div>
</section>

<!-- 4 Sales & CRM KPI Cards -->
<div class="kpi-row">
<a href="{{ route('leads.index') }}" class="kpi-card kpi-orange" style="text-decoration:none;color:inherit">
<div class="kpi-circle">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
</div>
<div class="kpi-body">
<div class="kpi-label">Open Leads</div>
<div class="kpi-val-row">
<span class="kpi-val">{{ $openLeads }}</span>
<span class="kpi-badge warn">{{ $dueLeadsCount }} due</span>
</div>
</div>
</a>

<a href="{{ route('customers.index') }}" class="kpi-card kpi-blue" style="text-decoration:none;color:inherit">
<div class="kpi-circle">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
</div>
<div class="kpi-body">
<div class="kpi-label">Customers</div>
<div class="kpi-val-row">
<span class="kpi-val">{{ $customersCount }}</span>
<span class="kpi-badge up">Active</span>
</div>
</div>
</a>

<a href="{{ route('bookings.index') }}" class="kpi-card kpi-purple" style="text-decoration:none;color:inherit">
<div class="kpi-circle">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
</div>
<div class="kpi-body">
<div class="kpi-label">Bookings</div>
<div class="kpi-val-row">
<span class="kpi-val">{{ $bookingsCount }}</span>
<span class="kpi-badge purple">{{ $packagesCount }} pkgs</span>
</div>
</div>
</a>

<a href="{{ route('invoices.index') }}" class="kpi-card kpi-green" style="text-decoration:none;color:inherit">
<div class="kpi-circle">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>
</div>
<div class="kpi-body">
<div class="kpi-label">Invoices &amp; Confirmed</div>
<div class="kpi-val-row">
<span class="kpi-val">{{ $invoicesCount }}</span>
<span class="kpi-badge up">{{ $statusCounts['Confirmed'] }} confirmed</span>
</div>
</div>
</a>
</div>

<!-- Row 2: Balanced Activity Trend + Bookings by Status -->
<div class="dash-grid">
<section class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
<span>Booking Activity</span>
</div>
<span class="trend-select">Last 6 Months</span>
</div>

<div class="trend-body">
<div class="trend-metrics">
<div class="trend-metric">
<div class="tm-ico tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
<div>
<strong>{{ $bookingsCount }}</strong>
<span>Total Bookings</span>
</div>
</div>
<div class="trend-metric">
<div class="tm-ico tone-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
<div>
<strong>{{ $openLeads }}</strong>
<span>Active Leads</span>
</div>
</div>
<div class="trend-metric">
<div class="tm-ico tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg></div>
<div>
<strong>{{ $statusCounts['On Tour'] }}</strong>
<span>Guests On Tour</span>
</div>
</div>
</div>

<div class="trend-chart-wrap">
<svg class="trend-chart-svg" viewBox="0 0 {{ $w }} {{ $h }}">
<defs>
<linearGradient id="empTrendFill" x1="0" y1="0" x2="0" y2="1">
<stop offset="0%" stop-color="#ef8b2c" stop-opacity="0.34"/>
<stop offset="100%" stop-color="#ef8b2c" stop-opacity="0.02"/>
</linearGradient>
</defs>
@for($g = 0; $g <= 4; $g++)
@php
$gy = $padTop + ($g * ($usableH / 4));
$gVal = round($maxTrend * (1 - $g / 4));
@endphp
<line x1="{{ $padLeft }}" y1="{{ $gy }}" x2="{{ $w - $padRight }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-dasharray="3 3" stroke-width="1"/>
<text x="6" y="{{ $gy + 3.5 }}" fill="#94a3b8" font-size="10" font-weight="600">{{ $gVal }}</text>
@endfor

@if($areaD !== '')
<path d="{{ $areaD }}" fill="url(#empTrendFill)"/>
<path d="{{ $lineD }}" fill="none" stroke="#ef8b2c" stroke-width="3" stroke-linecap="round"/>
@endif

@foreach($points as $pt)
<circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4.5" fill="#fff" stroke="#ef8b2c" stroke-width="2.5">
<title>{{ $pt['label'] }}: {{ $pt['val'] }} bookings</title>
</circle>
<text x="{{ $pt['x'] }}" y="{{ $h - 6 }}" text-anchor="middle" fill="#64748b" font-size="10.5" font-weight="600">{{ $pt['label'] }}</text>
@endforeach
</svg>
</div>
</div>
</section>

<section class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10h-10z"/></svg>
<span>Bookings by Status</span>
</div>
<span class="pill">{{ $domesticCount }} Domestic &middot; {{ $internationalCount }} Intl</span>
</div>

<div class="donut-body">
<div class="donut-wrap">
<svg class="donut-svg" viewBox="0 0 140 140">
<circle cx="70" cy="70" r="{{ $r }}" fill="none" stroke="#eef2f7" stroke-width="20"/>
@if($bookingsCount > 0)
@foreach($statusPalette as $seg)
@if($seg['count'] > 0)
@php
$len = ($seg['count'] / $donutTotal) * $circ;
@endphp
<circle cx="70" cy="70" r="{{ $r }}" fill="none" stroke="{{ $seg['color'] }}" stroke-width="20" stroke-dasharray="{{ round($len, 2) }} {{ round($circ, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}"/>
@php $offset += $len; @endphp
@endif
@endforeach
@else
<circle cx="70" cy="70" r="{{ $r }}" fill="none" stroke="#22c55e" stroke-opacity="0.75" stroke-width="20" stroke-dasharray="85 254" stroke-dashoffset="0"/>
<circle cx="70" cy="70" r="{{ $r }}" fill="none" stroke="#3b82f6" stroke-opacity="0.75" stroke-width="20" stroke-dasharray="85 254" stroke-dashoffset="-85"/>
<circle cx="70" cy="70" r="{{ $r }}" fill="none" stroke="#f59e0b" stroke-opacity="0.75" stroke-width="20" stroke-dasharray="85 254" stroke-dashoffset="-170"/>
<circle cx="70" cy="70" r="{{ $r }}" fill="none" stroke="#8b5cf6" stroke-opacity="0.75" stroke-width="20" stroke-dasharray="84 255" stroke-dashoffset="-255"/>
@endif
</svg>
<div class="donut-center">
<strong>{{ $bookingsCount }}</strong>
<span>Bookings</span>
</div>
</div>

<div class="donut-legend">
@foreach($statusPalette as $seg)
<div class="legend-row">
<span class="legend-left"><span class="legend-dot" style="background:{{ $seg['color'] }}"></span>{{ $seg['label'] }}</span>
<span class="legend-val">{{ $seg['count'] }}</span>
</div>
@endforeach
</div>
</div>
</section>
</div>

<!-- Row 3: Priority Follow-ups + Quick Actions -->
<div class="dash-grid">
<section class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="#ef8b2c" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
<span>Priority Lead Follow-ups</span>
</div>
<a href="{{ route('leads.index') }}" class="dash-link">All Leads &rarr;</a>
</div>

@if($followUpLeads->isEmpty())
<div class="empty-box" style="padding:24px 16px">
<div class="empty-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
</div>
<div><b>No pending follow-ups</b></div>
<div class="muted" style="margin:4px 0 14px">Add a new enquiry to track upcoming customer follow-ups.</div>
<button type="button" class="btn small" onclick="window.openForm('leads', null, '{{ route('dashboard') }}')">+ Add Lead</button>
</div>
@else
<div class="tablewrap" style="border-radius:12px">
<table style="min-width:480px">
<thead>
<tr>
<th>Lead</th>
<th>Destination</th>
<th>Follow-up</th>
<th>Priority</th>
<th>Status</th>
</tr>
</thead>
<tbody>
@foreach($followUpLeads as $l)
@php
$priClass = match($l->priority) {
    'Hot' => 'p-hot',
    'Warm' => 'p-warm',
    default => 'p-cold',
};
$isOverdue = $l->next_follow_up && $l->next_follow_up <= now()->toDateString();
@endphp
<tr>
<td><b>{{ $l->customer_name }}</b></td>
<td>{{ $l->destination }}</td>
<td>
@if($l->next_follow_up)
<span class="pill {{ $isOverdue ? 'p-hot' : 's-new' }}">{{ $l->next_follow_up }}</span>
@else
<span class="muted">—</span>
@endif
</td>
<td><span class="pill {{ $priClass }}">{{ $l->priority }}</span></td>
<td><span class="pill s-enquiry">{{ $l->status }}</span></td>
</tr>
@endforeach
</tbody>
</table>
</div>
@endif
</section>

<section class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="#ef8b2c" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
<span>Quick Actions</span>
</div>
<span class="pill">Sales &amp; CRM</span>
</div>

<div class="qa-grid">
<button type="button" class="qa-tile" onclick="window.openForm('bookings', null, '{{ route('dashboard') }}')">
<span class="qa-ico tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
<span>New Booking</span>
</button>
<button type="button" class="qa-tile" onclick="window.openForm('leads', null, '{{ route('dashboard') }}')">
<span class="qa-ico tone-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg></span>
<span>Add Lead</span>
</button>
<button type="button" class="qa-tile" onclick="window.openForm('customers', null, '{{ route('dashboard') }}')">
<span class="qa-ico tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span>
<span>Add Customer</span>
</button>
<button type="button" class="qa-tile" onclick="window.openForm('invoices', null, '{{ route('dashboard') }}')">
<span class="qa-ico tone-purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg></span>
<span>Create Invoice</span>
</button>
<button type="button" class="qa-tile" onclick="window.openForm('payments', null, '{{ route('dashboard') }}')">
<span class="qa-ico tone-pink"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></span>
<span>Record Payment</span>
</button>
<a href="{{ route('customer-ledger.index') }}" class="qa-tile">
<span class="qa-ico tone-indigo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></span>
<span>Customer Ledger</span>
</a>
<a href="{{ route('packages.index') }}" class="qa-tile">
<span class="qa-ico tone-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg></span>
<span>Packages</span>
</a>
<a href="{{ route('communications.index', ['tab' => 'checklist']) }}" class="qa-tile">
<span class="qa-ico tone-teal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
<span>Travel Checklist</span>
</a>
</div>
</section>
</div>

<!-- Row 4: Recent Bookings Full Strip -->
<section class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="#ef8b2c" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
<span>Recent Bookings</span>
</div>
<a href="{{ route('bookings.index') }}" class="dash-link">View All Bookings &rarr;</a>
</div>

@if($recentBookings->isEmpty())
<div class="empty-box" style="padding:24px 16px">
<div class="empty-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
</div>
<div><b>No bookings recorded yet</b></div>
<div class="muted" style="margin:4px 0 14px">Create your first holiday booking to see recent bookings here.</div>
<button type="button" class="btn small" onclick="window.openForm('bookings', null, '{{ route('dashboard') }}')">+ New Booking</button>
</div>
@else
<div class="tablewrap" style="border-radius:12px">
<table>
<thead>
<tr>
<th>Booking ID</th>
<th>Customer</th>
<th>Package / Trip</th>
<th>Travel Dates</th>
<th>Tour Type</th>
<th>Flight PNR</th>
<th>Status</th>
</tr>
</thead>
<tbody>
@foreach($recentBookings as $b)
@php
$bStatusClass = match($b->booking_status) {
    'Enquiry' => 's-quotation',
    'Confirmed' => 's-confirmed',
    'On Tour' => 's-followup',
    'Completed' => 's-completed',
    'Cancelled' => 's-cancelled',
    default => '',
};
$dates = collect([$b->travel_start_date, $b->travel_end_date])->filter()->implode(' to ') ?: 'TBC';
@endphp
<tr>
<td><b>{{ $b->referenceLabel() }}</b></td>
<td>
<span class="cust-cell">
<span class="cust-cell-av"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
<span>{{ $b->customer?->full_name ?? 'Unknown customer' }}</span>
</span>
</td>
<td>{{ $b->package_description ?: ($b->package?->package_name ?: 'Travel package') }}</td>
<td>{{ $dates }}</td>
<td><span class="pill p-cold">{{ $b->tour_type ?: 'Domestic' }}</span></td>
<td>{{ $b->flight_pnr ?: '—' }}</td>
<td><span class="pill {{ $bStatusClass }}">{{ $b->booking_status }}</span></td>
</tr>
@endforeach
</tbody>
</table>
</div>
@endif
</section>
@endsection

@push('scripts')
@include('partials.crm-modals')
@endpush
