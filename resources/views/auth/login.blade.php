@extends('layouts.guest')

@section('content')
<div id="loginView" class="loginwrap">
<svg class="login-corner-swoosh" viewBox="0 0 160 135" fill="none" aria-hidden="true">
<path d="M0 0 H155 C112 22 44 68 0 130 Z" fill="#f97316"/>
</svg>

<svg class="login-bottom-wave" viewBox="0 0 1440 130" preserveAspectRatio="none" aria-hidden="true">
<path d="M0 112 C420 96 860 36 1440 8 L1440 130 L0 130 Z" fill="#f97316"/>
<path d="M0 124 C460 108 910 50 1440 20 L1440 130 L0 130 Z" fill="#0d2d52"/>
</svg>

<div class="login-stage">
<div class="login-hero-col">
<div class="login-brand-lockup">
<img src="{{ asset('images/pullani-logo.png') }}" alt="Pullani Holidays">
<div class="login-brand-tag">CRM 7 &bull; CENTRAL MANAGEMENT</div>
<div class="login-brand-bar"></div>
</div>

<h2 class="login-hero-title">
Travel Business<br>
Operations,<br>
<span class="accent-word">Simplified.</span>
</h2>

<p class="login-hero-desc">A unified CRM to manage enquiries, bookings, customers, payments and vendor operations with complete control.</p>

<div class="login-mini-grid">
<div class="login-mini-card">
<div class="login-mini-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M9 15l2 2 4-4"/></svg>
</div>
<span>Bookings</span>
</div>
<div class="login-mini-card">
<div class="login-mini-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
</div>
<span>Customers</span>
</div>
<div class="login-mini-card">
<div class="login-mini-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>
</div>
<span>Invoices</span>
</div>
<div class="login-mini-card">
<div class="login-mini-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
</div>
<span>Reports</span>
</div>
</div>
</div>

<section class="login">
<span class="login-badge">Pullani Holidays CRM 7</span>
<h1>Sign in to CRM</h1>
<p class="login-sub">Access your travel business management portal</p>

<form id="loginForm" method="POST" action="{{ route('login.submit') }}">
@csrf
<div class="field">
<label for="email">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><path d="M22 6l-10 7L2 6"/></svg>
Email Address
</label>
<div class="input-ico-wrap">
<svg class="lead-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><path d="M22 6l-10 7L2 6"/></svg>
<input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" placeholder="admin@pullaniholidays.com" required>
</div>
</div>

<div class="field">
<label for="password">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
Password
</label>
<div class="input-ico-wrap">
<svg class="lead-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
<input id="password" name="password" type="password" class="has-eye" autocomplete="current-password" placeholder="Enter password" required>
<button type="button" class="pw-toggle" id="pwToggleBtn" aria-label="Show password" title="Show / hide password" onclick="window.toggleLoginPw()">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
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
<svg viewBox="0 0 420 70" preserveAspectRatio="none">
<g fill="#cbd5e1" opacity="0.55">
  <path d="M52 58 V42 H57 V38 H74 V42 H79 V58 Z M58 46 H62 V53 H58 Z M66 46 H70 V53 H66 Z M73 46 H76 V53 H73 Z"/>
  <path d="M135 58 L143 24 L145 11 L147 24 L155 58 H149 L145 45 L141 58 Z M142 36 H148"/>
  <path d="M210 58 V30 H214 L217 16 L220 30 H224 V58 Z M215 36 H219 V40 H215 Z"/>
  <path d="M285 58 V36 H279 V32 H311 V36 H305 V58 H300 V36 H290 V58 Z M277 28 Q295 25 313 28 L311 31 H279 Z"/>
</g>
<path d="M0 64 Q190 54 420 46 L420 70 L0 70 Z" fill="#f97316" opacity="0.92"/>
<path d="M0 68 Q200 60 420 53 L420 70 L0 70 Z" fill="#ffffff" opacity="0.28"/>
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
