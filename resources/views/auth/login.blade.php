@extends('layouts.guest')

@section('content')
<div id="loginView" class="loginwrap">
<svg class="login-bottom-wave" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true">
<path d="M0 112 C280 92 640 124 980 92 C1210 70 1350 38 1440 12 L1440 140 L0 140 Z" fill="#f97316"/>
<path d="M0 124 C300 106 660 132 1010 104 C1230 84 1360 56 1440 32 L1440 140 L0 140 Z" fill="#0a2f5c"/>
</svg>

<div class="login-stage">
<div class="login-hero-col">
<div>
<div class="login-brand-lockup">
<img src="{{ asset('images/pullani-logo.png') }}" alt="Pullani Holidays">
<div class="login-brand-tag">CRM 7 &bull; CENTRAL MANAGEMENT</div>
<div class="login-brand-bar"></div>
</div>

<h2 class="login-hero-title">
Travel Business<br>
Operations, <span class="accent-word">Simplified.</span>
</h2>

<p class="login-hero-desc">A unified CRM to manage enquiries, bookings, customers, payments and vendor operations with complete control.</p>
</div>

<div class="login-mini-grid">
<div class="login-mini-card">
<div class="login-mini-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M9 15l2 2 4-4"/></svg>
</div>
<div><strong>Bookings</strong><small>Tours &amp; schedules</small></div>
</div>
<div class="login-mini-card">
<div class="login-mini-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
</div>
<div><strong>Customers</strong><small>Profiles &amp; WhatsApp</small></div>
</div>
<div class="login-mini-card">
<div class="login-mini-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>
</div>
<div><strong>Invoices</strong><small>GST tax &amp; PDFs</small></div>
</div>
<div class="login-mini-card">
<div class="login-mini-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
</div>
<div><strong>Reports</strong><small>Ledgers &amp; dues</small></div>
</div>
</div>
</div>

<section class="login">
<div class="login-head">
<span class="login-badge">Pullani Holidays CRM 7</span>
<h1>Sign in to CRM</h1>
<p class="login-sub">Access your travel business management portal</p>
</div>

<form id="loginForm" method="POST" action="{{ route('login.submit') }}">
@csrf
<div class="field">
<div class="input-ico-wrap">
<svg class="lead-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><path d="M22 6l-10 7L2 6"/></svg>
<input id="email" name="email" type="email" autocomplete="username" aria-label="Email Address" value="{{ old('email') }}" placeholder="Email Address" required>
</div>
</div>

<div class="field">
<div class="input-ico-wrap">
<svg class="lead-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
<input id="password" name="password" type="password" class="has-eye" autocomplete="current-password" aria-label="Password" placeholder="Password" required>
<button type="button" class="pw-toggle" id="pwToggleBtn" aria-label="Show password" title="Show / hide password" onclick="window.toggleLoginPw()">
<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
</button>
</div>
</div>

<div class="login-aux-row">
<label class="login-remember">
<input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
<span>Remember me</span>
</label>
<button type="button" id="resetBtn" class="login-reset-link" onclick="window.submitResetForm()">Forgot password?</button>
</div>

<button type="submit" class="btn login-submit">
<span>Sign In</span>
<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
</button>
</form>

<form id="resetForm" method="POST" action="{{ route('password.email') }}" style="display:none">
@csrf
<input type="hidden" name="email" id="resetEmail">
</form>

<div id="loginMsg">
@if(session('login_error'))
<div class="msg err">{{ session('login_error') }}</div>
@endif
@if(session('login_status'))
<div class="msg ok">{{ session('login_status') }}</div>
@endif
@if($errors->any())
<div class="msg err">{{ $errors->first() }}</div>
@endif
</div>

<div class="login-landmarks" aria-hidden="true">
<svg viewBox="0 0 420 94" preserveAspectRatio="xMidYMax slice">
<defs>
  <linearGradient id="skyFade" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0%" stop-color="#94a3b8" stop-opacity="0.32"/>
    <stop offset="100%" stop-color="#94a3b8" stop-opacity="0.62"/>
  </linearGradient>
</defs>

<!-- Soft ground mist -->
<path d="M0 82 Q210 75 420 82 L420 94 L0 94 Z" fill="#e2e8f0" opacity="0.55"/>

<!-- Detailed Architectural Skyline Silhouettes -->
<g fill="url(#skyFade)">
  <!-- Big Ben Clock Tower -->
  <path fill-rule="evenodd" d="M54 20 L57 12 L60 20 L61 33 H63 V53 H62 V82 H52 V53 H51 V33 H53 Z M57 38 A3.2 3.2 0 1 0 57 44.4 A3.2 3.2 0 1 0 57 38 Z"/>

  <!-- Cityscape & Ferris Wheel -->
  <rect x="73" y="59" width="8" height="23" rx="1"/>
  <rect x="83" y="51" width="9" height="31" rx="1"/>
  <circle cx="108" cy="59" r="11.5" fill="none" stroke="#94a3b8" stroke-opacity="0.48" stroke-width="1.4"/>
  <circle cx="108" cy="59" r="2" fill="#94a3b8" opacity="0.5"/>
  <path d="M108 59 L101 82 M108 59 L115 82 M98 59 H118 M108 48 V70" stroke="#94a3b8" stroke-opacity="0.38" stroke-width="0.9"/>

  <!-- Eiffel Tower with lattice cutouts -->
  <path fill-rule="evenodd" d="M156 12 L157 12 L158.5 29 C161 46 167 64 176 82 H169.5 C166 73 161 68 156.5 68 C152 68 147 73 143.5 82 H137 C146 64 152 46 154.5 29 Z M153.2 44 H159.8 L161.8 54 H151.2 Z M150.5 58 H162.5 L165 65 H148 Z"/>
  <rect x="148.5" y="54" width="16" height="2.2" rx="1"/>
  <rect x="151.5" y="40" width="10" height="1.8" rx="0.9"/>

  <!-- Colosseum with real curved arches -->
  <path fill-rule="evenodd" d="M196 47 C210 45 224 45 236 49 L246 53 V82 H196 Z M201 54 A2.6 2.6 0 0 1 206.2 54 V62 H201 Z M210 53 A2.6 2.6 0 0 1 215.2 53 V62 H210 Z M219 53 A2.6 2.6 0 0 1 224.2 53 V62 H219 Z M228 54 A2.6 2.6 0 0 1 233.2 54 V62 H228 Z M201 68 A2.6 2.6 0 0 1 206.2 68 V77 H201 Z M210 68 A2.6 2.6 0 0 1 215.2 68 V77 H210 Z M219 68 A2.6 2.6 0 0 1 224.2 68 V77 H219 Z M228 68 A2.6 2.6 0 0 1 233.2 68 V77 H228 Z M237 68 A2.4 2.4 0 0 1 241.8 68 V77 H237 Z"/>

  <!-- Taj Mahal with dome, chhatris & 4 minarets -->
  <path fill-rule="evenodd" d="M298 24 L299.2 29 C308 34 311 42 308 49 H322 V55 H328 V82 H270 V55 H276 V49 H290 C287 42 290 34 298.8 29 Z M293 82 V64 C293 59 305 59 305 64 V82 Z"/>
  <path d="M261 82 V49 H264.5 V82 Z M262.7 45 L260.5 49 H265 Z"/>
  <path d="M333.5 82 V49 H337 V82 Z M335.2 45 L333 49 H337.5 Z"/>
  <path d="M280 49 Q283 43 286 49 Z M312 49 Q315 43 318 49 Z"/>
</g>

<!-- Flight Trail + Airplane -->
<path d="M238 35 Q286 27 328 17" fill="none" stroke="#94a3b8" stroke-width="1.2" stroke-dasharray="3 3" opacity="0.55"/>
<path d="M331 16 L343 11 L338 19 L335 17 L332 20 Z" fill="#64748b" opacity="0.58"/>

<!-- Subtle Bottom-Right Orange Curve Accent -->
<path d="M235 94 Q345 86 420 62 L420 94 Z" fill="#f97316" opacity="0.92"/>
<path d="M280 94 Q368 88 420 71 L420 94 Z" fill="#ffffff" opacity="0.22"/>
</svg>
</div>
</section>
</div>
</div>
@endsection

@push('scripts')
<script>
window.toggleLoginPw = () => {
  const input = document.getElementById('password');
  if (!input) return;
  input.type = input.type === 'password' ? 'text' : 'password';
};

window.submitResetForm = () => {
  const email = document.getElementById('email').value.trim();
  if (!email) {
    document.getElementById('loginMsg').innerHTML = '<div class="msg err">Enter your email address first</div>';
    document.getElementById('email').focus();
    return;
  }
  document.getElementById('resetEmail').value = email;
  document.getElementById('resetForm').submit();
};
</script>
@endpush
