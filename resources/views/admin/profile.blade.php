@extends('layouts.app')

@section('title', 'Admin Profile & Password | Pullani Holidays CRM 7')
@section('page-title', 'Admin Profile')

@section('content')
@php
$initial = strtoupper(substr($admin->name ?: 'A', 0, 1));
$isEditingProfile = $errors->hasAny(['name', 'email', 'phone', 'designation']);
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
.admin-pw-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.admin-pw-wrap input {
  padding-right: 48px !important;
}
.admin-pw-eye {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  width: 34px;
  height: 34px;
  border-radius: 9px;
  border: 0;
  background: transparent;
  color: #64748b;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background .15s ease, color .15s ease;
}
.admin-pw-eye:hover {
  background: #f1f5f9;
  color: #0f253d;
}
.admin-pw-eye svg {
  width: 17px;
  height: 17px;
  pointer-events: none;
}
.field-err {
  margin-top: 5px;
  font-size: 12px;
  font-weight: 600;
  color: #dc2626;
}
.profile-info-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}
.profile-info-item {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 12px 14px;
}
.profile-info-item span {
  display: block;
  font-size: 11px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .05em;
  color: #64748b;
  margin-bottom: 4px;
}
.profile-info-item b {
  display: block;
  font-size: 14px;
  font-weight: 700;
  color: #0f253d;
  word-break: break-word;
}
@media (max-width: 600px) {
  .profile-info-grid { grid-template-columns: 1fr; }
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

    <div id="adminProfileView" class="{{ $isEditingProfile ? 'hidden' : '' }}">
      <div class="profile-info-grid">
        <div class="profile-info-item">
          <span>Full Name</span>
          <b>{{ $admin->name }}</b>
        </div>
        <div class="profile-info-item">
          <span>Login Email</span>
          <b>{{ $admin->email }}</b>
        </div>
        <div class="profile-info-item">
          <span>Phone Number</span>
          <b>{{ $admin->phone ?: 'Not set' }}</b>
        </div>
        <div class="profile-info-item">
          <span>Designation</span>
          <b>{{ $admin->designation ?: 'Administrator' }}</b>
        </div>
      </div>

      <div class="card-foot" style="margin-top:18px">
        <button type="button" id="editAdminProfileBtn" class="btn" onclick="window.toggleAdminProfileEdit(true)">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="margin-right:6px"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
          Edit Profile
        </button>
      </div>
    </div>

    <form id="adminProfileEdit" class="{{ $isEditingProfile ? '' : 'hidden' }}" method="POST" action="{{ route('admin-profile.update') }}">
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

      <div class="card-foot" style="margin-top:18px;gap:10px">
        <button type="button" class="btn secondary" onclick="window.toggleAdminProfileEdit(false)">Cancel</button>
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
          <div class="admin-pw-wrap">
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" placeholder="Enter current password">
            <button type="button" class="admin-pw-eye" aria-label="Show or hide password" title="Show / hide password" onclick="window.toggleAdminPw('current_password', this)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          @error('current_password')<div class="field-err">{{ $message }}</div>@enderror
        </div>

        <div class="field span2">
          <label for="new_password">New Password <span class="req-star">*</span></label>
          <div class="admin-pw-wrap">
            <input id="new_password" name="password" type="password" required minlength="6" autocomplete="new-password" placeholder="Enter new password (min 6 characters)">
            <button type="button" class="admin-pw-eye" aria-label="Show or hide password" title="Show / hide password" onclick="window.toggleAdminPw('new_password', this)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          @error('password')<div class="field-err">{{ $message }}</div>@enderror
        </div>

        <div class="field span2">
          <label for="password_confirmation">Confirm New Password <span class="req-star">*</span></label>
          <div class="admin-pw-wrap">
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password" placeholder="Re-enter new password">
            <button type="button" class="admin-pw-eye" aria-label="Show or hide password" title="Show / hide password" onclick="window.toggleAdminPw('password_confirmation', this)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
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
window.toggleAdminProfileEdit = function (editing) {
  const viewBox = document.getElementById('adminProfileView');
  const editForm = document.getElementById('adminProfileEdit');
  if (!viewBox || !editForm) return;
  viewBox.classList.toggle('hidden', editing);
  editForm.classList.toggle('hidden', !editing);
  if (editing) {
    document.getElementById('admin_name')?.focus();
  }
};

window.toggleAdminPw = function (inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  if (btn) {
    btn.innerHTML = show
      ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
      : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  }
};
</script>
@endsection
