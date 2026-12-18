@extends('layouts.app')

@section('title', 'Full Account Backup | Pullani Holidays CRM 7')
@section('page-title', 'Full Account Backup')

@section('content')
@php
$hasExplicitFilter = request()->hasAny(['preset', 'month', 'year', 'from_date', 'to_date']);
$initialMode = ! $hasExplicitFilter
    ? 'month_pick'
    : match ($range['preset']) {
        'year_pick' => 'year_pick',
        'custom' => 'custom',
        'all' => 'all',
        default => 'month_pick',
    };
$selectedMonth = $range['month'] ?? $defaultMonth;
$selectedYear = $range['year'] ?? $defaultYear;
@endphp

<style>
.backup-panel {
  background: #ffffff;
  border: 1px solid #dbe3ed;
  border-top: 4px solid #ef8b2c;
  border-radius: 18px;
  padding: 28px;
  box-shadow: 0 12px 30px rgba(15, 23, 42, .05);
}
.backup-panel-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding-bottom: 18px;
  border-bottom: 1px solid #e2e8f0;
  margin-bottom: 24px;
}
.backup-panel-head h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 800;
  color: #0f253d;
}
.backup-panel-head p {
  margin: 4px 0 0;
  font-size: 13px;
  color: #64748b;
}
.backup-form-grid {
  display: grid;
  grid-template-columns: minmax(220px, 1fr) minmax(260px, 1.4fr) minmax(240px, .9fr);
  gap: 18px;
  align-items: end;
}
.backup-range-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}
.backup-field label {
  display: block;
  font-size: 11.5px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .06em;
  color: #475569;
  margin-bottom: 8px;
}
.backup-field select,
.backup-field input[type="date"] {
  width: 100%;
  height: 48px;
  padding: 0 14px;
  border: 1.5px solid #cbd5e1;
  border-radius: 12px;
  background: #f8fafc;
  font-size: 14px;
  font-weight: 600;
  color: #0f253d;
  cursor: pointer;
  transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
}
.backup-field select:focus,
.backup-field input[type="date"]:focus {
  outline: none;
  border-color: #ef8b2c;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(239, 139, 44, .14);
}
.backup-full-banner {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 48px;
  padding: 10px 14px;
  border-radius: 12px;
  background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
  border: 1.5px solid #86efac;
  color: #14532d;
  font-size: 13.5px;
  font-weight: 700;
}
.backup-download-btn {
  width: 100%;
  justify-content: center;
  height: 48px;
  font-size: 14.5px;
  font-weight: 800;
  border-radius: 12px;
  box-shadow: 0 8px 20px rgba(234, 88, 12, .24);
}
.backup-status-strip {
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px dashed #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
  font-size: 13px;
  color: #475569;
}
.backup-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #eff6ff;
  color: #1e3a8a;
  border: 1px solid #bfdbfe;
  border-radius: 999px;
  padding: 6px 14px;
  font-weight: 700;
  font-size: 12.5px;
}
@media (max-width: 980px) {
  .backup-form-grid { grid-template-columns: 1fr; gap: 16px; }
}
@media (max-width: 580px) {
  .backup-panel { padding: 18px; }
  .backup-range-grid { grid-template-columns: 1fr; }
}
</style>

<div class="page-hero">
  <div>
    <span class="hero-badge">System &middot; Data Export &amp; Backup</span>
    <h1>Full Account Excel Backup</h1>
    <div class="muted">Select month, year, custom date range, or full access below and download your Excel (.xlsx) backup.</div>
  </div>
  <div class="actions">
    <span class="pill s-confirmed">.XLSX &middot; Multi-Sheet Backup</span>
  </div>
</div>

<div class="backup-panel">
  <div class="backup-panel-head">
    <div>
      <h2>Download Account Backup</h2>
      <p>Choose your backup option from the dropdown and click Download Excel Backup.</p>
    </div>
  </div>

  <form id="backupExportForm" method="GET" action="{{ route('backup.excel') }}">
    <div class="backup-form-grid">
      <div class="backup-field">
        <label for="backupModeSelect">Select Backup Type</label>
        <select id="backupModeSelect" name="preset" onchange="window.setBackupMode(this.value)">
          <option value="month_pick" {{ $initialMode === 'month_pick' ? 'selected' : '' }}>Select Month</option>
          <option value="year_pick" {{ $initialMode === 'year_pick' ? 'selected' : '' }}>Select Year</option>
          <option value="custom" {{ $initialMode === 'custom' ? 'selected' : '' }}>Date Range (From - To)</option>
          <option value="all" {{ $initialMode === 'all' ? 'selected' : '' }}>Full Access (Complete Backup)</option>
        </select>
      </div>

      <div>
        <div id="backupMonthBox" class="backup-field {{ $initialMode === 'month_pick' ? '' : 'hidden' }}">
          <label for="backupMonthSelect">Select Month</label>
          <select id="backupMonthSelect" name="month" onchange="window.updateBackupSummary()">
            @foreach($monthOptions as $ym => $label)
              <option value="{{ $ym }}" {{ $selectedMonth === $ym ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>

        <div id="backupYearBox" class="backup-field {{ $initialMode === 'year_pick' ? '' : 'hidden' }}">
          <label for="backupYearSelect">Select Year</label>
          <select id="backupYearSelect" name="year" onchange="window.updateBackupSummary()">
            <optgroup label="Calendar Year (Jan - Dec)">
              @foreach($calendarYears as $yr => $label)
                <option value="{{ $yr }}" {{ $selectedYear === (string) $yr ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </optgroup>
            <optgroup label="Financial Year (Apr - Mar)">
              @foreach($financialYears as $fyKey => $label)
                <option value="{{ $fyKey }}" {{ $selectedYear === (string) $fyKey ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </optgroup>
          </select>
        </div>

        <div id="backupCustomBox" class="backup-range-grid {{ $initialMode === 'custom' ? '' : 'hidden' }}">
          <div class="backup-field">
            <label for="backupFromDate">From Date</label>
            <input id="backupFromDate" name="from_date" type="date" value="{{ $range['from'] ?? '' }}" onchange="window.updateBackupSummary()">
          </div>
          <div class="backup-field">
            <label for="backupToDate">To Date</label>
            <input id="backupToDate" name="to_date" type="date" value="{{ $range['to'] ?? '' }}" onchange="window.updateBackupSummary()">
          </div>
        </div>

        <div id="backupAllBox" class="{{ $initialMode === 'all' ? '' : 'hidden' }}">
          <div class="backup-field">
            <label>Backup Scope</label>
            <div class="backup-full-banner">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
              <span>Complete CRM history (all years &amp; modules)</span>
            </div>
          </div>
        </div>
      </div>

      <div>
        <button type="submit" class="btn backup-download-btn">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="margin-right:8px"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Download Excel Backup (.xlsx)
        </button>
      </div>
    </div>

    <div class="backup-status-strip">
      <span>Includes Leads, Customers, Bookings, Payments, Vendors, Expenses, Ledgers &amp; P&amp;L</span>
      <span class="backup-status-pill">Selected: <strong id="backupSummaryText">{{ $range['label'] }}</strong></span>
    </div>
  </form>
</div>

<script>
window.setBackupMode = function (mode) {
  const modeSelect = document.getElementById('backupModeSelect');
  const monthBox = document.getElementById('backupMonthBox');
  const yearBox = document.getElementById('backupYearBox');
  const customBox = document.getElementById('backupCustomBox');
  const allBox = document.getElementById('backupAllBox');
  const monthSelect = document.getElementById('backupMonthSelect');
  const yearSelect = document.getElementById('backupYearSelect');
  const fromDate = document.getElementById('backupFromDate');
  const toDate = document.getElementById('backupToDate');

  if (modeSelect && modeSelect.value !== mode) {
    modeSelect.value = mode;
  }

  monthBox.classList.toggle('hidden', mode !== 'month_pick');
  yearBox.classList.toggle('hidden', mode !== 'year_pick');
  customBox.classList.toggle('hidden', mode !== 'custom');
  allBox.classList.toggle('hidden', mode !== 'all');

  monthSelect.disabled = mode !== 'month_pick';
  yearSelect.disabled = mode !== 'year_pick';
  fromDate.disabled = mode !== 'custom';
  toDate.disabled = mode !== 'custom';

  if (mode === 'custom') {
    fromDate.required = true;
    toDate.required = true;
  } else {
    fromDate.required = false;
    toDate.required = false;
  }

  window.updateBackupSummary();
};

window.updateBackupSummary = function () {
  const mode = document.getElementById('backupModeSelect').value;
  const textEl = document.getElementById('backupSummaryText');

  if (mode === 'month_pick') {
    const sel = document.getElementById('backupMonthSelect');
    const opt = sel.options[sel.selectedIndex];
    textEl.textContent = opt ? opt.text : 'Selected Month';
  } else if (mode === 'year_pick') {
    const sel = document.getElementById('backupYearSelect');
    const opt = sel.options[sel.selectedIndex];
    textEl.textContent = opt ? opt.text : 'Selected Year';
  } else if (mode === 'custom') {
    const fromVal = document.getElementById('backupFromDate').value;
    const toVal = document.getElementById('backupToDate').value;
    if (fromVal && toVal) {
      textEl.textContent = fromVal + ' to ' + toVal;
    } else if (fromVal) {
      textEl.textContent = 'From ' + fromVal;
    } else if (toVal) {
      textEl.textContent = 'Up to ' + toVal;
    } else {
      textEl.textContent = 'Choose From & To dates';
    }
  } else {
    textEl.textContent = 'Full Access (Complete Backup)';
  }
};

document.addEventListener('DOMContentLoaded', function () {
  window.setBackupMode(@json($initialMode));
});
</script>
@endsection
