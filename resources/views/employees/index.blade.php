@extends('layouts.app')

@section('title', 'Employee Accounts | Pullani Holidays CRM 7')
@section('page-title', 'Employee Accounts')

@section('content')
<div class="page-hero">
<div>
<span class="hero-badge">System &middot; Staff Access</span>
<h1>Employee Accounts</h1>
<div class="muted">Create CRM employee login accounts with custom Login ID &amp; password, update details, or delete access anytime.</div>
</div>
<div class="actions">
<button type="button" class="btn" onclick="window.openEmployeeForm()">+ Add Employee</button>
</div>
</div>

<div class="data-card">
<div class="data-toolbar">
<div class="data-toolbar-left">
<div class="search-wrap">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
<input class="search" id="empSearchInput" placeholder="Search employees by name, email, phone, designation..." oninput="window.filterTableRows('empSearchInput', 'employeesTbody')">
</div>
<a href="{{ route('employees.index') }}" class="btn secondary small">Refresh</a>
</div>
<span class="count-pill">{{ $employees->count() }} {{ Str::plural('employee', $employees->count()) }}</span>
</div>

<div id="tableArea">
@if($employees->isEmpty())
<div class="empty-box">
<div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
<div><b>No employees added yet</b></div>
<div class="muted" style="margin:4px 0 14px">Click Add Employee to create login ID &amp; password for your staff.</div>
<button type="button" class="btn small" onclick="window.openEmployeeForm()">+ Add Employee</button>
</div>
@else
<div class="tablewrap">
<table>
<thead>
<tr>
<th>Employee</th>
<th>Login ID (Email)</th>
<th>Phone</th>
<th>Role</th>
<th>Created</th>
<th>Actions</th>
</tr>
</thead>
<tbody id="employeesTbody">
@foreach($employees as $emp)
@php
$initials = strtoupper(mb_substr(trim((string) $emp->name), 0, 1)) ?: 'E';
$empPayload = [
    'id' => $emp->id,
    'name' => $emp->name,
    'email' => $emp->email,
    'phone' => $emp->phone,
    'designation' => $emp->designation,
];
@endphp
<tr data-search="{{ strtolower(($emp->name ?? '').' '.($emp->email ?? '').' '.($emp->phone ?? '').' '.($emp->designation ?? '')) }}">
<td>
<div style="display:flex;align-items:center;gap:10px">
<span style="width:34px;height:34px;border-radius:10px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;display:grid;place-items:center;font-weight:700;font-size:13px;flex-shrink:0">{{ $initials }}</span>
<div>
<div><b>{{ $emp->name }}</b></div>
<div class="muted" style="font-size:12px">{{ $emp->designation ?: 'CRM Employee' }}</div>
</div>
</div>
</td>
<td><b>{{ $emp->email }}</b></td>
<td>{{ $emp->phone ?: '—' }}</td>
<td><span class="pill s-enquiry">Employee</span></td>
<td>{{ $emp->created_at?->timezone('Asia/Kolkata')->format('d M Y') ?: '—' }}</td>
<td>
<div class="actions">
<button type="button" class="btn secondary btn-icon" title="Edit employee / reset password" aria-label="Edit employee" onclick='window.openEmployeeForm(@json($empPayload))'>
<x-action-icon name="edit" />
</button>
<form method="POST" action="{{ route('employees.destroy', $emp) }}" onsubmit="return confirm('Delete employee account for {{ addslashes($emp->name) }}? They will no longer be able to log in.')">
@csrf
@method('DELETE')
<button type="submit" class="btn danger btn-icon" title="Delete employee" aria-label="Delete employee">
<x-action-icon name="delete" />
</button>
</form>
</div>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="table-pager" data-pager-for="employeesTbody"></div>
@endif
</div>
</div>
@endsection

@push('scripts')
<script>
window.toggleEmpPw = (inputId, btn) => {
  const input = document.getElementById(inputId);
  if (!input) return;
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  if (btn) btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
};

window.openEmployeeForm = (emp = null) => {
  const isEdit = Boolean(emp && emp.id);
  const storeUrl = @json(route('employees.store'));
  const actionUrl = isEdit ? @json(url('/employees')) + '/' + encodeURIComponent(emp.id) : storeUrl;
  const methodField = isEdit ? '<input type="hidden" name="_method" value="PUT">' : '';
  const pwLabel = isEdit ? 'New Password (optional)' : 'Login Password <span class="req-star">*</span>';
  const pwPlaceholder = isEdit ? 'Leave blank to keep current password' : 'Set login password (min. 4 chars)';
  const pwRequired = isEdit ? '' : 'required';

  const html = `<form method="POST" action="${esc(actionUrl)}" autocomplete="off">
    <input type="hidden" name="_token" value="${esc(window.CRM_CSRF)}">
    ${methodField}
    <div class="modal-scroll">
      <div class="formgrid">
        <div class="modal-section">Employee Details</div>
        <div class="field">
          <label>Employee Full Name <span class="req-star">*</span></label>
          <input name="name" value="${esc(emp?.name || '')}" placeholder="e.g. Rahul Sharma" required>
        </div>
        <div class="field">
          <label>Mobile Number</label>
          <input name="phone" type="tel" value="${esc(emp?.phone || '')}" placeholder="e.g. +91 98765 43210">
        </div>
        <div class="field span2">
          <label>Designation / Department</label>
          <input name="designation" value="${esc(emp?.designation || '')}" placeholder="e.g. Tour Executive, Sales, Accounts">
        </div>
        <div class="modal-section">CRM Login Credentials</div>
        <div class="field">
          <label>Login ID (Email Address) <span class="req-star">*</span></label>
          <input name="email" type="email" value="${esc(emp?.email || '')}" placeholder="e.g. rahul@pullaniholidays.com" autocomplete="off" required>
        </div>
        <div class="field">
          <label>${pwLabel}</label>
          <div style="position:relative;display:flex;align-items:center">
            <input id="modal_emp_password" name="password" type="password" placeholder="${esc(pwPlaceholder)}" minlength="4" autocomplete="new-password" style="padding-right:42px;width:100%" ${pwRequired}>
            <button type="button" aria-label="Show password" title="Show / hide password" onclick="window.toggleEmpPw('modal_emp_password', this)" style="position:absolute;right:8px;background:transparent;border:0;color:#64748b;cursor:pointer;padding:4px;display:grid;place-items:center">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-foot">
      <span class="muted" style="font-size:12px"><span class="req-star">*</span> Required fields &middot; Login URL: {{ url('/login') }}</span>
      <div class="modal-foot-actions">
        <button type="button" class="btn secondary" onclick="window.closeForm()">Cancel</button>
        <button type="submit" class="btn">${isEdit ? 'Save Changes' : 'Create Employee Account'}</button>
      </div>
    </div>
  </form>`;

  window.openModal(
    isEdit ? 'Edit Employee Account' : 'Add Employee Account',
    html,
    isEdit ? 'Update employee details, login ID or reset password' : 'Set employee details, login ID (email) and password'
  );
};
</script>
@endpush
