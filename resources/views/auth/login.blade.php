@extends('layouts.guest')

@section('content')
<div id="loginView" class="loginwrap">
<svg class="login-corner-swoosh" viewBox="0 0 180 145" fill="none" aria-hidden="true">
<path d="M0 0 H180 C124 24 46 74 0 145 Z" fill="#f97316"/>
</svg>

<svg class="login-bottom-wave" viewBox="0 0 1440 165" preserveAspectRatio="none" aria-hidden="true">
<path d="M180 165 C540 142 980 68 1440 12 L1440 165 Z" fill="#f97316"/>
<path d="M230 165 C590 146 1020 82 1440 30 L1440 165 Z" fill="#0c3463"/>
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
<svg viewBox="0 0 420 86" preserveAspectRatio="none">
<g fill="#94a3b8" opacity="0.58">
  <path d="M46 68 V46 H52 V41 H74 V46 H80 V68 Z M53 51 H58 V61 H53 Z M61 51 H66 V61 H61 Z M69 51 H73 V61 H69 Z"/>
  <path d="M132 68 L142 26 L145 10 L148 26 L158 68 H151 L145 50 L139 68 Z M141 40 H149"/>
  <path d="M210 68 V34 H215 L218 16 L221 34 H226 V68 Z M216 41 H220 V46 H216 Z"/>
  <path d="M288 68 V40 H281 V35 H317 V40 H310 V68 H304 V40 H294 V68 Z M278 30 Q299 26 320 30 L317 34 H281 Z"/>
</g>
<path d="M0 78 Q195 66 420 56 L420 86 L0 86 Z" fill="#f97316" opacity="0.95"/>
<path d="M0 83 Q210 73 420 64 L420 86 L0 86 Z" fill="#ffffff" opacity="0.30"/>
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
