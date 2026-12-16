@extends('layouts.guest')

@section('content')
<div id="loginView" class="loginwrap">
<div class="login-shell">
<aside class="login-visual">
<div class="login-brand-pill">
<img src="{{ asset('images/pullani-logo.png') }}" alt="Pullani Holidays">
<span>WE PLAN. YOU EXPLORE. YOU MAKE MEMORIES.</span>
</div>

<div class="login-visual-copy">
<h2>Travel Operations, Simplified.</h2>
<p>Manage enquiries, confirmed bookings, GST invoices, vendor payouts, and customer communication from one central CRM.</p>
</div>

<div class="login-perks">
<div class="login-perk">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg>
<span>Lead Pipeline &amp; 1-Click Booking Conversion</span>
</div>
<div class="login-perk">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
<span>GST Tax Rules, Invoices &amp; Live Account Ledgers</span>
</div>
<div class="login-perk">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
<span>Branded WhatsApp Updates &amp; Fillable Travel Checklists</span>
</div>
</div>
</aside>

<section class="login">
<span class="login-badge">Pullani Holidays Portal</span>
<h1>CRM 7 Sign in</h1>
<p class="login-sub">Sign in with your authorized team email and password.</p>

<form id="loginForm" method="POST" action="{{ route('login.submit') }}">
@csrf
<div class="field">
<label for="email">Email address</label>
<div class="input-ico-wrap">
<svg class="lead-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><path d="M22 6l-10 7L2 6"/></svg>
<input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" placeholder="name@pullaniholidays.com" required>
</div>
</div>

<div class="field">
<label for="password">Password</label>
<div class="input-ico-wrap">
<svg class="lead-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
<input id="password" name="password" type="password" class="has-eye" autocomplete="current-password" placeholder="Enter your password" required>
<button type="button" class="pw-toggle" id="pwToggleBtn" aria-label="Show password" title="Show / hide password" onclick="window.toggleLoginPw()">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
</button>
</div>
</div>

<button type="submit" class="btn login-submit">Sign in</button>
</form>

<div class="login-aux-row">
<span class="muted" style="font-size:12px">Trouble signing in?</span>
<form id="resetForm" method="POST" action="{{ route('password.email') }}" style="margin:0">
@csrf
<input type="hidden" name="email" id="resetEmail">
<button type="submit" id="resetBtn" class="login-reset-link">Send password reset email</button>
</form>
</div>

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

<p class="login-foot-note">New accounts and staff permissions are managed securely in the CRM admin database, not from this public login page.</p>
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

document.getElementById('resetForm').addEventListener('submit', function(e) {
  const email = document.getElementById('email').value.trim();
  if (!email) {
    e.preventDefault();
    document.getElementById('loginMsg').innerHTML = '<div class="msg err">Enter your email address first</div>';
    return;
  }
  document.getElementById('resetEmail').value = email;
});
</script>
@endpush
