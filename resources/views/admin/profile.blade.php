@extends('layouts.app')

@section('title', 'Admin Profile & Password | Pullani Holidays CRM 7')
@section('page-title', 'Admin Profile')

@section('content')
@php
$initial = strtoupper(substr($admin->name ?: 'A', 0, 1));
@endphp

<style>
.profile-header-box {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 16px;
  border-radius: 14px;
  background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
  border: 1px solid #dbeafe;
  margin-bottom: 18px;
}
.profile-avatar-lg {
  width: 54px;
  height: 54px;
  border-radius: 14px;
  background: linear-gradient(135deg, #0f253d 0%, #1e3a8a 100%);
  color: #ffffff;
  font-size: 21px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 6px 14px rgba(15, 37, 61, .18);
}
.pw-wrap {
  position: relative;
}
.pw-wrap input {
  padding-right: 44px;
}
.pw-toggle {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  border: 0;
  background: transparent;
  color: #64748b;
  cursor: pointer;
  padding: 4px 6px;
  font-size: 12px;
  font-weight: 700;
}
.pw-toggle:hover {
  color: #0f253d;
}
.field-err {
  margin-top: 5px;
  font-size: 12px;
  font-weight: 600;
  color: #dc2626;
}
</style>

<div class="page-hero">
  <div>
    <span class="hero-badge">System &middot; Account Security</span>
    <h1>Admin Profile &amp; Password</h1>
    <div class="muted">Manage administrator profile information and change your login password securely.</div>
  </div>
  <div class="actions">
    <span class="pill s-confirmed">Administrator Account</span>
  </div>
</div>

<div class="settings-grid">
  <div class="panel" style="margin:0;border-top:3.5px solid #3b82f6">
    <div class="panel-head">
      <h2>Profile Details</h2>
      <span class="pill s-new">Admin</span>
    </div>

    <div class="profile-header-box">
      <div class="profile-avatar-lg">{{ $initial }}</div>
      <div style="min-width:0">
        <div style="font-size:16px;font-weight:800;color:#0f253d">{{ $admin->name }}</div>
        <div class="muted" style="font-size:13px">{{ $admin->email }}</div>
      </div>
    </div>

    <form method="POST" action="{{ route('admin-profile.update') }}">
      @csrf
      @method('PUT')

      <div class="formgrid">
        <div class="field span2">
          <label for="admin_name">Full Name <span class="req-star">*</span></label>
          <input id="admin_name" name="name" type="text" required value="{{ old('name', $admin->name) }}" placeholder="e.g. Pullani Admin">
          @error('name')<div class="field-err">{{ $message }}</div>@enderror
        </div>

        <div class="field span2">
          <label for="admin_email">Login Email <span class="req-star">*</span></label>
          <input id="admin_email" name="email" type="email" required value="{{ old('email', $admin->email) }}" placeholder="admin@pullaniholidays.com">
          @error('email')<div class="field-err">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="admin_phone">Phone Number</label>
          <input id="admin_phone" name="phone" type="tel" value="{{ old('phone', $admin->phone) }}" placeholder="e.g. +91 9960000083">
          @error('phone')<div class="field-err">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="admin_designation">Designation</label>
          <input id="admin_designation" name="designation" type="text" value="{{ old('designation', $admin->designation) }}" placeholder="e.g. Managing Director">
          @error('designation')<div class="field-err">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="card-foot" style="margin-top:18px">
        <button type="submit" class="btn">Save Profile</button>
      </div>
    </form>
  </div>

  <div class="panel" style="margin:0;border-top:3.5px solid #ef8b2c">
    <div class="panel-head">
      <h2>Change Password</h2>
      <span class="pill p-hot">Security</span>
    </div>

    <div class="tool-note" style="margin-bottom:16px">
      Enter your current password to verify your identity, then choose a new password (minimum 6 characters).
    </div>

    <form method="POST" action="{{ route('admin-profile.password') }}">
      @csrf
      @method('PUT')

      <div class="formgrid">
        <div class="field span2">
          <label for="current_password">Current Password <span class="req-star">*</span></label>
          <div class="pw-wrap">
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" placeholder="Enter current password">
            <button type="button" class="pw-toggle" onclick="window.toggleAdminPw('current_password', this)">Show</button>
          </div>
          @error('current_password')<div class="field-err">{{ $message }}</div>@enderror
        </div>

        <div class="field span2">
          <label for="new_password">New Password <span class="req-star">*</span></label>
          <div class="pw-wrap">
            <input id="new_password" name="password" type="password" required minlength="6" autocomplete="new-password" placeholder="Enter new password (min 6 characters)">
            <button type="button" class="pw-toggle" onclick="window.toggleAdminPw('new_password', this)">Show</button>
          </div>
          @error('password')<div class="field-err">{{ $message }}</div>@enderror
        </div>

        <div class="field span2">
          <label for="password_confirmation">Confirm New Password <span class="req-star">*</span></label>
          <div class="pw-wrap">
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password" placeholder="Re-enter new password">
            <button type="button" class="pw-toggle" onclick="window.toggleAdminPw('password_confirmation', this)">Show</button>
          </div>
        </div>
      </div>

      <div class="card-foot" style="margin-top:18px">
        <button type="submit" class="btn">Update Password</button>
      </div>
    </form>
  </div>
</div>

<script>
window.toggleAdminPw = function (inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  if (btn) btn.textContent = show ? 'Hide' : 'Show';
};
</script>
@endsection
