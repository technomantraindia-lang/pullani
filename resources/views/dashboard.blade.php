@extends('layouts.app')

@section('title', 'Pullani Holidays | CRM 7')
@section('page-title', 'Pullani Holidays CRM 7')

@section('content')
@use('App\Support\CrmFormat')

@php
// Build smooth SVG trend curve coordinates for the 6 months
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

// Donut segments (r=54, circumference = 2 * pi * 54 = 339.292)
$r = 54;
$circ = 2 * pi() * $r;
$donutTotal = max(1, array_sum($statusCounts));
$statusPalette = [
    ['key' => 'Confirmed', 'label' => 'Confirmed', 'color' => '#22c55e', 'count' => $statusCounts['Confirmed']],
    ['key' => 'Enquiry', 'label' => 'Pending', 'color' => '#3b82f6', 'count' => $statusCounts['Enquiry']],
    ['key' => 'Completed', 'label' => 'Completed', 'color' => '#f59e0b', 'count' => $statusCounts['Completed'] + $statusCounts['On Tour']],
    ['key' => 'Cancelled', 'label' => 'Cancelled', 'color' => '#8b5cf6', 'count' => $statusCounts['Cancelled']],
];
$offset = 0;
@endphp

<!-- Scenic Travel Hero Banner -->
<section class="travel-hero">
<div class="travel-hero-content">
<h1>Welcome back,<br>{{ auth()->user()->name ?: 'Pullani Admin' }} 👋</h1>
<p>Manage your travel business, bookings, customers and payments — all in one place.</p>
<div class="travel-hero-actions">
<button type="button" class="btn pill-btn" onclick="window.openForm('bookings', null, '{{ route('dashboard') }}')">+ New Booking</button>
<button type="button" class="btn ghost pill-btn" onclick="window.openForm('leads', null, '{{ route('dashboard') }}')">+ Add Lead</button>
</div>
</div>
</section>

<!-- 4 Wave KPI Stat Cards -->
<div class="kpi-row">
<div class="kpi-card kpi-orange">
<div class="kpi-circle">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
</div>
<div class="kpi-body">
<div class="kpi-label">Open Leads</div>
<div class="kpi-val-row">
<span class="kpi-val">{{ $openLeads }}</span>
<span class="kpi-badge warn">{{ $dueLeadsCount }} due</span>
</div>
</div>
<svg class="kpi-wave" viewBox="0 0 300 44" preserveAspectRatio="none">
<defs><linearGradient id="wOrange" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#ef8b2c" stop-opacity="0.20"/><stop offset="100%" stop-color="#ef8b2c" stop-opacity="0.03"/></linearGradient></defs>
<path d="M0,34 C75,38 145,20 215,24 C255,26 280,14 300,12 L300,44 L0,44 Z" fill="url(#wOrange)"/>
<path d="M0,34 C75,38 145,20 215,24 C255,26 280,14 300,12" fill="none" stroke="#f7be86" stroke-width="1.5"/>
</svg>
</div>

<div class="kpi-card kpi-blue">
<div class="kpi-circle">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
</div>
<div class="kpi-body">
<div class="kpi-label">Customers</div>
<div class="kpi-val-row">
<span class="kpi-val">{{ $customersCount }}</span>
<span class="kpi-badge up">Active</span>
</div>
</div>
<svg class="kpi-wave" viewBox="0 0 300 44" preserveAspectRatio="none">
<defs><linearGradient id="wBlue" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#3b82f6" stop-opacity="0.18"/><stop offset="100%" stop-color="#3b82f6" stop-opacity="0.03"/></linearGradient></defs>
<path d="M0,34 C75,38 145,20 215,24 C255,26 280,14 300,12 L300,44 L0,44 Z" fill="url(#wBlue)"/>
<path d="M0,34 C75,38 145,20 215,24 C255,26 280,14 300,12" fill="none" stroke="#93c5fd" stroke-width="1.5"/>
</svg>
</div>

<div class="kpi-card kpi-purple">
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
<svg class="kpi-wave" viewBox="0 0 300 44" preserveAspectRatio="none">
<defs><linearGradient id="wPurple" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#8b5cf6" stop-opacity="0.18"/><stop offset="100%" stop-color="#8b5cf6" stop-opacity="0.03"/></linearGradient></defs>
<path d="M0,34 C75,38 145,20 215,24 C255,26 280,14 300,12 L300,44 L0,44 Z" fill="url(#wPurple)"/>
<path d="M0,34 C75,38 145,20 215,24 C255,26 280,14 300,12" fill="none" stroke="#c4b5fd" stroke-width="1.5"/>
</svg>
</div>

<div class="kpi-card kpi-green">
<div class="kpi-circle">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12M6 8h12M6 13l8.5 8M6 13h3a4 4 0 0 0 0-8"/></svg>
</div>
<div class="kpi-body">
<div class="kpi-label">Booking Value</div>
<div class="kpi-val-row">
<span class="kpi-val">{{ CrmFormat::money($bookingValue) }}</span>
</div>
</div>
<svg class="kpi-wave" viewBox="0 0 300 44" preserveAspectRatio="none">
<defs><linearGradient id="wGreen" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#16a34a" stop-opacity="0.18"/><stop offset="100%" stop-color="#16a34a" stop-opacity="0.03"/></linearGradient></defs>
<path d="M0,34 C75,38 145,20 215,24 C255,26 280,14 300,12 L300,44 L0,44 Z" fill="url(#wGreen)"/>
<path d="M0,34 C75,38 145,20 215,24 C255,26 280,14 300,12" fill="none" stroke="#86efac" stroke-width="1.5"/>
</svg>
</div>
</div>

<!-- Middle Row: Booking Trend + Bookings by Status -->
<div class="dash-grid">
<section class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
<span>Booking Trend</span>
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
<div class="tm-ico tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12M6 8h12M6 13l8.5 8M6 13h3a4 4 0 0 0 0-8"/></svg></div>
<div>
<strong>{{ CrmFormat::money($bookingValue) }}</strong>
<span>Booking Value</span>
</div>
</div>
<div class="trend-metric">
<div class="tm-ico tone-purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></div>
<div>
<strong>{{ CrmFormat::money($paymentsReceived) }}</strong>
<span>Payments Received</span>
</div>
</div>
</div>

<div class="trend-chart-wrap">
<svg class="trend-chart-svg" viewBox="0 0 {{ $w }} {{ $h }}">
<defs>
<linearGradient id="trendFill" x1="0" y1="0" x2="0" y2="1">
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
<path d="{{ $areaD }}" fill="url(#trendFill)"/>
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
<span class="pill">Outstanding: {{ CrmFormat::money($outstandingBalance) }}</span>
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

<!-- Bottom Row: Recent Bookings + Quick Actions -->
<div class="dash-grid">
<section class="dash-card">
<div class="dash-card-head">
<div class="dash-card-title">
<svg viewBox="0 0 24 24" fill="none" stroke="#ef8b2c" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
<span>Recent Bookings</span>
</div>
<a href="{{ route('bookings.index') }}" class="dash-link">View All &rarr;</a>
</div>

@if($recentBookings->isEmpty())
<div class="empty-box" style="padding:28px 16px">
<div class="empty-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
</div>
<div><b>No bookings recorded yet</b></div>
<div class="muted" style="margin:4px 0 14px">Create your first holiday booking to see recent transactions here.</div>
<button type="button" class="btn small" onclick="window.openForm('bookings', null, '{{ route('dashboard') }}')">+ New Booking</button>
</div>
@else
<div class="tablewrap" style="border-radius:12px">
<table style="min-width:520px">
<thead>
<tr>
<th>Booking ID</th>
<th>Customer</th>
<th>Package / Trip</th>
<th>Amount</th>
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
<td><b>{{ CrmFormat::money($b->final_amount) }}</b></td>
<td><span class="pill {{ $bStatusClass }}">{{ $b->booking_status }}</span></td>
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
<span class="pill">{{ $invoicesCount }} Invoices</span>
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
<a href="{{ route('packages.index') }}" class="qa-tile">
<span class="qa-ico tone-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg></span>
<span>Add Package</span>
</a>
<a href="{{ route('customer-checklist.index') }}" class="qa-tile">
<span class="qa-ico tone-teal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
<span>Travel Checklist</span>
</a>
<a href="{{ route('expenses.index') }}" class="qa-tile">
<span class="qa-ico tone-indigo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 2v20l3-2 3 2 3-2 3 2 4-2V2z"/><path d="M8 8h8M8 12h8"/></svg></span>
<span>Add Expense</span>
</a>
</div>
</section>
</div>
@endsection

@push('scripts')
@include('partials.crm-modals')
@endpush
