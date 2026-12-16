@extends('layouts.guest')

@section('content')
<div id="loginView" class="loginwrap">
<section class="login">
<div class="brand">
<img class="brand-logo login-logo" src="{{ asset('images/pullani-logo.png') }}" alt="Pullani Holidays">
<small>WE PLAN. YOU EXPLORE. YOU MAKE MEMORIES.</small>
</div>
<h1>CRM 7 Sign in</h1>
<p class="muted">Secure access for authorized team members.</p>
<form id="loginForm" method="POST" action="{{ route('login.submit') }}">
@csrf
<div class="field">
<label>Email address</label>
<input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required>
</div>
<div class="field">
<label>Password</label>
<input id="password" name="password" type="password" autocomplete="current-password" required>
</div>
<button type="submit" class="btn" style="width:100%">Sign in</button>
</form>

<form id="resetForm" method="POST" action="{{ route('password.email') }}" style="margin-top:9px">
@csrf
<input type="hidden" name="email" id="resetEmail">
<button type="submit" id="resetBtn" class="btn secondary" style="width:100%">Send password reset email</button>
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
<p class="muted" style="font-size:12px">New accounts and staff permissions are managed securely in the CRM admin database, not from this public login page.</p>
</section>
</div>
@endsection

@push('scripts')
<script>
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
