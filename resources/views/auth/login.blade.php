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
<svg viewBox="0 0 420 92" preserveAspectRatio="none">
<g fill="#94a3b8" opacity="0.52">
  <!-- Spire / Tower -->
  <path d="M62 76 V54 H65 V48 H63 L66 38 L69 48 H67 V54 H70 V76 Z M66 28 V38"/>
  <!-- Eiffel Tower -->
  <path d="M118 76 L128 32 L130 14 L132 32 L142 76 H135 L130 56 L125 76 Z M126 44 H134"/>
  <!-- Colosseum -->
  <path d="M174 76 V52 H182 V46 H216 V52 H224 V76 Z M181 56 H186 V68 H181 Z M191 56 H196 V68 H191 Z M201 56 H206 V68 H201 Z M211 56 H216 V68 H211 Z"/>
  <!-- Taj Mahal -->
  <path d="M254 76 V52 H260 V46 Q276 30 292 46 V52 H298 V76 Z M245 76 V46 H249 V76 Z M303 76 V46 H307 V76 Z M276 30 V38"/>
  <!-- Tiny Airplane -->
  <path d="M266 26 L278 21 L274 28 L266 26 Z" fill="#64748b" opacity="0.65"/>
</g>
<path d="M240 92 Q355 82 420 56 L420 92 Z" fill="#f97316"/>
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
