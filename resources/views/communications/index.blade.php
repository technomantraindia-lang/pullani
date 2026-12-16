@extends('layouts.app')

@section('title', 'Customer Communication | Pullani Holidays CRM 7')
@section('page-title', 'Customer Communication')

@section('content')
@php
$activeTab = ($activeTab ?? request()->query('tab')) === 'checklist' ? 'checklist' : 'messages';
@endphp

<div class="page-hero">
<div>
<span class="hero-badge">Messaging &amp; Checklist Hub</span>
<h1>Customer Communication</h1>
<div class="muted">Send branded WhatsApp / SMS / Email updates and generate interactive fillable Travel Checklist PDFs from one place.</div>
</div>
<span class="pill">WhatsApp &middot; PDF Checklist</span>
</div>

<div class="data-card" style="margin-bottom:18px">
<div class="filter-tabs" role="tablist" aria-label="Customer communication tools" style="border-bottom:0">
<button type="button" role="tab" aria-selected="{{ $activeTab === 'messages' ? 'true' : 'false' }}" class="filter-tab {{ $activeTab === 'messages' ? 'active' : '' }}" data-comm-tab="messages" onclick="window.switchCommTab('messages')">
WhatsApp &amp; Messaging <span class="tab-cnt">6 Templates</span>
</button>
<button type="button" role="tab" aria-selected="{{ $activeTab === 'checklist' ? 'true' : 'false' }}" class="filter-tab {{ $activeTab === 'checklist' ? 'active' : '' }}" data-comm-tab="checklist" onclick="window.switchCommTab('checklist')">
Travel Checklist PDF <span class="tab-cnt">Fillable Form</span>
</button>
</div>
</div>

<div id="commMessagesPane" class="{{ $activeTab === 'checklist' ? 'hidden' : '' }}">
<div class="tool-grid">
<section class="tool-card">
<div class="tool-card-head">
<div class="tool-card-title">
<div class="tool-card-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
</div>
<div>
<h3>Compose customer update</h3>
<small>Auto-fills booking value, payments &amp; balance</small>
</div>
</div>
<span class="pill s-confirmed">Instant Preview</span>
</div>

<div class="tool-card-body">
<div class="formgrid">
<div class="field">
<label>Customer <span class="req-star">*</span></label>
<select id="cm_customer" onchange="window.communicationCustomerChanged()">
<option value="">Select customer…</option>
@foreach($customers as $c)
<option value="{{ $c->id }}">{{ $c->full_name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>
@endforeach
</select>
</div>
<div class="field">
<label>Related booking</label>
<select id="cm_booking" onchange="window.refreshCustomerMessage()">
<option value="">Select booking…</option>
@foreach($bookings as $b)
<option value="{{ $b->id }}">{{ $b->referenceLabel() }} · {{ $b->package_description ?: 'Travel booking' }}</option>
@endforeach
</select>
</div>
</div>

<div class="field">
<label>Message template</label>
<select id="cm_type" onchange="window.refreshCustomerMessage()">
<option value="booking_confirmation">Booking confirmation</option>
<option value="payment_received">Payment received</option>
<option value="balance_due">Balance reminder</option>
<option value="booking_update">Booking update</option>
<option value="documents">Travel documents ready</option>
<option value="departure">Pre-departure message</option>
</select>
</div>

<div class="field" style="margin-bottom:0">
<label>Message</label>
<textarea id="cm_message" rows="8" oninput="window.syncMessagePreview()" placeholder="Select a customer above to generate a branded Pullani Holidays update…"></textarea>
</div>
<div id="cm_msg"></div>
</div>

<div class="tool-card-foot">
<span class="muted" style="font-size:12px">Choose delivery channel</span>
<div class="actions">
<button type="button" class="btn whatsapp" onclick="window.sendCustomerWhatsApp()">WhatsApp</button>
<button type="button" class="btn secondary" onclick="window.sendCustomerSMS()">SMS</button>
<button type="button" class="btn secondary" onclick="window.sendCustomerEmail()">Email</button>
</div>
</div>
</section>

<section class="tool-card">
<div class="tool-card-head">
<div class="tool-card-title">
<div class="tool-card-ico tone-green">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
</div>
<div>
<h3>Customer &amp; WhatsApp preview</h3>
<small>Live account balance &amp; message bubble</small>
</div>
</div>
<button type="button" class="btn secondary small" onclick="window.copyCustomerMessage()">Copy Message</button>
</div>

<div class="tool-card-body" style="display:flex;flex-direction:column;gap:14px">
<div class="preview-box" id="cmSummaryBox" style="margin:0">
<div class="muted">Select a customer &amp; booking to view contact details, booking value, received amount, and pending balance.</div>
</div>

<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:14px;padding:14px 16px;flex:1">
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
<span style="font-size:11.5px;font-weight:700;color:#15803d;letter-spacing:.4px;text-transform:uppercase">WhatsApp Bubble Preview</span>
<span class="muted" id="cmPreviewRecipient" style="font-size:11.5px">No recipient</span>
</div>
<div id="cmBubblePreview" style="font-size:13px;line-height:1.55;color:#1e293b;white-space:pre-wrap;word-break:break-word">Select a customer above to preview the message exactly as it will appear in WhatsApp.</div>
</div>
</div>
</section>
</div>
</div>

<div id="commChecklistPane" class="{{ $activeTab === 'checklist' ? '' : 'hidden' }}">
<div class="tool-grid">
<section class="tool-card">
<div class="tool-card-head">
<div class="tool-card-title">
<div class="tool-card-ico">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 15l2 2 4-4"/></svg>
</div>
<div>
<h3>Generate customer PDF</h3>
<small>Select traveller &amp; booking to pre-fill checklist</small>
</div>
</div>
<span class="pill s-new">Fillable Form</span>
</div>

<div class="tool-card-body">
<div class="formgrid">
<div class="field">
<label>Customer <span class="req-star">*</span></label>
<select id="cl_customer" onchange="window.checklistCustomerChanged()">
<option value="">Select customer…</option>
@foreach($customers as $c)
<option value="{{ $c->id }}">{{ $c->full_name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>
@endforeach
</select>
</div>
<div class="field">
<label>Checklist type</label>
<select id="cl_type" onchange="window.renderChecklistPreview()">
<option value="international">International travel</option>
<option value="domestic">Domestic travel</option>
</select>
</div>
</div>

<div class="field">
<label>Booking <span class="req-star">*</span></label>
<select id="cl_booking">
<option value="">Select booking…</option>
@foreach($bookings as $b)
<option value="{{ $b->id }}">{{ $b->referenceLabel() }} · {{ $b->package_description ?: 'Travel booking' }}</option>
@endforeach
</select>
</div>

<div class="field" style="margin-bottom:0">
<label>Additional note (optional)</label>
<textarea id="cl_note" placeholder="Any customer-specific instruction (e.g. Reach airport 3 hours early, carry original passport)…"></textarea>
</div>
<div id="cl_msg"></div>
</div>

<div class="tool-card-foot">
<span class="muted" style="font-size:12px">Downloads ready-to-share A4 fillable PDF</span>
<button type="button" class="btn" id="clBtn" onclick="window.generateCustomerChecklistPDF()">
<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
<span>Generate fillable PDF</span>
</button>
</div>
</section>

<section class="tool-card">
<div class="tool-card-head">
<div class="tool-card-title">
<div class="tool-card-ico tone-blue">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
</div>
<div>
<h3>What the customer receives</h3>
<small>Live preview of PDF contents</small>
</div>
</div>
<span class="pill" id="clPreviewTypePill">International</span>
</div>

<div class="tool-card-body">
<ul class="info-list">
<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg><span>Pullani Holidays branded checklist with company logo &amp; contacts</span></li>
<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg><span>Customer, booking reference &amp; travel dates pre-filled</span></li>
<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg><span>Interactive PDF checkboxes customers can tick &amp; save</span></li>
</ul>

<div class="checklist-preview-box" id="clPreviewBox"></div>
</div>
</section>
</div>
</div>
@endsection

@push('scripts')
@php
$cmCustomers = $customers->map(fn($c) => ['id' => $c->id, 'full_name' => $c->full_name, 'phone' => $c->phone, 'email' => $c->email])->values();
$cmBookings = $bookings->map(fn($b) => [
    'id' => $b->id,
    'customer_id' => $b->customer_id,
    'ref' => $b->referenceLabel(),
    'package_description' => $b->package_description,
    'travel_start_date' => $b->travel_start_date,
    'travel_end_date' => $b->travel_end_date,
    'final_amount' => $b->final_amount,
    'total_amount' => $b->total_amount,
])->values();
$cmPayments = $payments->map(fn($p) => ['booking_id' => $p->booking_id, 'amount' => $p->amount, 'payment_date' => $p->payment_date])->values();
@endphp
<script>
const CM_CUSTOMERS = @json($cmCustomers);
const CM_BOOKINGS = @json($cmBookings);
const CM_PAYMENTS = @json($cmPayments);

window.switchCommTab = function(tab) {
  const active = tab === 'checklist' ? 'checklist' : 'messages';
  document.querySelectorAll('[data-comm-tab]').forEach(btn => {
    const isMatch = btn.getAttribute('data-comm-tab') === active;
    btn.classList.toggle('active', isMatch);
    btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
  });
  const msgPane = document.getElementById('commMessagesPane');
  const clPane = document.getElementById('commChecklistPane');
  if (msgPane) msgPane.classList.toggle('hidden', active !== 'messages');
  if (clPane) clPane.classList.toggle('hidden', active !== 'checklist');

  if (window.history && window.history.replaceState) {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', active);
    window.history.replaceState({}, '', url.toString());
  }
};

function cmMsg(s, kind = 'err') {
  $('cm_msg').innerHTML = `<div class="msg ${kind === 'ok' ? 'ok' : 'err'}">${esc(s)}</div>`;
}
function clMsg(s, kind = 'err') {
  $('cl_msg').innerHTML = `<div class="msg ${kind === 'ok' ? 'ok' : 'err'}">${esc(s)}</div>`;
}
function normalizedPhone(p) {
  let n = String(p || '').replace(/\D/g, '');
  if (n.length === 10) n = '91' + n;
  return n;
}
function messageFor(type, c, b) {
  const total = Number(b?.final_amount ?? b?.total_amount ?? 0);
  const bookingPayments = CM_PAYMENTS.filter(p => p.booking_id === b?.id);
  const received = bookingPayments.reduce((s, p) => s + Number(p.amount || 0), 0);
  const balance = Math.max(0, total - received);
  const latest = bookingPayments.sort((a, z) => (z.payment_date || '').localeCompare(a.payment_date || ''))[0];
  const ref = b ? b.ref : '—', destination = b?.package_description || 'your holiday';
  const templates = {
    booking_confirmation: `Dear ${c.full_name},\n\nGreetings from Pullani Holidays! Your booking ${ref} for ${destination} is recorded. Travel dates: ${b?.travel_start_date || 'To be confirmed'} to ${b?.travel_end_date || 'To be confirmed'}. Booking value: ${money(total)}. We look forward to planning a wonderful holiday for you.\n\nTHINK 5 STAR THINK PULLANI HOLIDAYS`,
    payment_received: `Dear ${c.full_name},\n\nThank you. We confirm receipt of ${money(Number(latest?.amount || 0))} on ${latest?.payment_date || today()} towards booking ${ref}. Total booking value: ${money(total)}. Total received: ${money(received)}. Balance payable: ${money(balance)}.\n\nThank you for choosing Pullani Holidays.`,
    balance_due: `Dear ${c.full_name},\n\nA friendly reminder for booking ${ref} (${destination}). Booking value: ${money(total)}. Amount received: ${money(received)}. Balance payable: ${money(balance)}. Kindly arrange the balance by the agreed due date. Please contact us if you need assistance.\n\nRegards, Pullani Holidays`,
    booking_update: `Dear ${c.full_name},\n\nThis is an update regarding your Pullani Holidays booking ${ref}. Current tour details: ${destination}. Travel dates: ${b?.travel_start_date || 'TBC'} to ${b?.travel_end_date || 'TBC'}. Please contact us if you have any questions.`,
    documents: `Dear ${c.full_name},\n\nYour travel documents for booking ${ref} are ready. Please review the attached documents carefully and keep a copy accessible during your journey. Thank you for choosing Pullani Holidays.`,
    departure: `Dear ${c.full_name},\n\nYour holiday is approaching! Booking reference: ${ref}. Destination: ${destination}. Travel dates: ${b?.travel_start_date || 'TBC'} to ${b?.travel_end_date || 'TBC'}. Please review your travel documents, check-in requirements and baggage allowance before departure. Wishing you a wonderful journey!\n\nPullani Holidays`
  };
  return templates[type] || templates.booking_update;
}

window.communicationCustomerChanged = () => {
  const cid = $('cm_customer').value;
  const filtered = CM_BOOKINGS.filter(b => !cid || b.customer_id === cid);
  $('cm_booking').innerHTML = '<option value="">Select booking…</option>' + filtered.map(b =>
    `<option value="${esc(b.id)}">${esc(b.ref)} · ${esc(b.package_description || 'Travel booking')}</option>`
  ).join('');
  window.refreshCustomerMessage();
};

window.refreshCustomerMessage = () => {
  const c = CM_CUSTOMERS.find(x => x.id === $('cm_customer')?.value);
  const b = CM_BOOKINGS.find(x => x.id === $('cm_booking')?.value);
  if (c) $('cm_message').value = messageFor($('cm_type').value, c, b);
  window.syncMessagePreview();
};

window.syncMessagePreview = () => {
  const c = CM_CUSTOMERS.find(x => x.id === $('cm_customer')?.value);
  const b = CM_BOOKINGS.find(x => x.id === $('cm_booking')?.value);
  const msg = ($('cm_message')?.value || '').trim();
  const sumBox = $('cmSummaryBox');
  const recEl = $('cmPreviewRecipient');
  const bubEl = $('cmBubblePreview');

  if (sumBox) {
    if (!c) {
      sumBox.innerHTML = '<div class="muted">Select a customer &amp; booking to view contact details, booking value, received amount, and pending balance.</div>';
    } else {
      const total = Number(b?.final_amount ?? b?.total_amount ?? 0);
      const received = b ? CM_PAYMENTS.filter(p => p.booking_id === b.id).reduce((s, p) => s + Number(p.amount || 0), 0) : 0;
      const balance = Math.max(0, total - received);
      sumBox.innerHTML = `
        <div><b>Customer:</b> ${esc(c.full_name)} ${c.phone ? '(' + esc(c.phone) + ')' : ''}</div>
        <div><b>Email:</b> ${esc(c.email || '—')}</div>
        ${b ? `<div><b>Booking:</b> ${esc(b.ref)} &middot; ${esc(b.package_description || 'Travel booking')}</div>
        <div><b>Value:</b> ${money(total)} &nbsp;|&nbsp; <b>Paid:</b> <span style="color:#15803d">${money(received)}</span> &nbsp;|&nbsp; <b>Due:</b> <span style="color:${balance > 0 ? '#dc2626' : '#15803d'}">${money(balance)}</span></div>` : '<div class="muted">No specific booking selected</div>'}
      `;
    }
  }
  if (recEl) recEl.textContent = c ? `${c.full_name}${c.phone ? ' · ' + c.phone : ''}` : 'No recipient';
  if (bubEl) bubEl.textContent = msg || 'Select a customer above to preview the message exactly as it will appear in WhatsApp.';
};

window.copyCustomerMessage = async () => {
  const text = ($('cm_message')?.value || '').trim();
  if (!text) return cmMsg('Generate or enter a message first.');
  try {
    await navigator.clipboard.writeText(text);
    cmMsg('Message copied to clipboard.', 'ok');
  } catch (_) {
    cmMsg('Could not copy automatically — please copy from the text box.');
  }
};

function selectedCommunication() {
  const c = CM_CUSTOMERS.find(x => x.id === $('cm_customer')?.value);
  const b = CM_BOOKINGS.find(x => x.id === $('cm_booking')?.value);
  if (!c) { cmMsg('Select a customer first.'); return null; }
  return { c, b, message: $('cm_message').value.trim() };
}

window.sendCustomerWhatsApp = () => {
  const x = selectedCommunication();
  if (!x) return;
  const phone = normalizedPhone(x.c.phone);
  if (!phone) return cmMsg('This customer has no mobile number saved.');
  window.open(`https://wa.me/${phone}?text=${encodeURIComponent(x.message)}`, '_blank', 'noopener');
  cmMsg('WhatsApp opened. Review the message and press Send in WhatsApp.', 'ok');
};

window.sendCustomerSMS = () => {
  const x = selectedCommunication();
  if (!x) return;
  const phone = String(x.c.phone || '').replace(/[^+\d]/g, '');
  if (!phone) return cmMsg('This customer has no mobile number saved.');
  location.href = `sms:${phone}?body=${encodeURIComponent(x.message)}`;
};

window.sendCustomerEmail = () => {
  const x = selectedCommunication();
  if (!x) return;
  if (!x.c.email) return cmMsg('This customer has no email address saved.');
  location.href = `mailto:${encodeURIComponent(x.c.email)}?subject=${encodeURIComponent('Update from Pullani Holidays')}&body=${encodeURIComponent(x.message)}`;
};

const CL_GROUPS = {
  international: [
    ['Passport & Visa', ['Passport copy received', 'Passport validity checked', 'Visa application / approval checked', 'Passport-size photographs received', 'Travel insurance confirmed']],
    ['Travel Arrangements', ['International flight tickets checked', 'Hotel confirmations checked', 'Airport transfers confirmed', 'Currency / forex guidance shared', 'International roaming guidance shared', 'Final itinerary and vouchers shared', 'Emergency contacts shared', 'Customer briefed on immigration & baggage']]
  ],
  domestic: [
    ['Travel Documents', ['Government photo ID (where required)', 'Passenger names checked against ID', 'Flight / train tickets checked', 'Hotel confirmations checked', 'Airport / station transfers confirmed', 'Travel insurance details (if arranged)', 'Final itinerary shared', 'Emergency contact details shared', 'Special requests reconfirmed', 'Customer briefed on departure']]
  ]
};

window.renderChecklistPreview = () => {
  const type = $('cl_type')?.value || 'international';
  if ($('clPreviewTypePill')) $('clPreviewTypePill').textContent = type === 'international' ? 'International' : 'Domestic';
  const groups = CL_GROUPS[type] || CL_GROUPS.international;
  $('clPreviewBox').innerHTML = groups.map(([h, items]) => `
    <div style="margin-bottom:10px">
      <h4>${esc(h)}</h4>
      <div class="checklist-items-grid">${items.map(it => `<div class="checklist-item-chip"><span class="checklist-box-sq"></span><span>${esc(it)}</span></div>`).join('')}</div>
    </div>
  `).join('');
};
window.renderChecklistPreview();

window.checklistCustomerChanged = () => {
  const cid = $('cl_customer').value;
  const filtered = CM_BOOKINGS.filter(b => !cid || b.customer_id === cid);
  $('cl_booking').innerHTML = '<option value="">Select booking…</option>' + filtered.map(b =>
    `<option value="${esc(b.id)}">${esc(b.ref)} · ${esc(b.package_description || 'Travel booking')}</option>`
  ).join('');
};

window.generateCustomerChecklistPDF = async () => {
  const cid = $('cl_customer').value, bid = $('cl_booking').value;
  const c = CM_CUSTOMERS.find(x => x.id === cid);
  const b = CM_BOOKINGS.find(x => x.id === bid);
  const type = $('cl_type').value;
  const note = ($('cl_note').value || '').trim();

  if (!c || !b || b.customer_id !== cid) {
    return clMsg('Please select a customer and one of their bookings.');
  }

  const btn = $('clBtn');
  if (btn) { btn.disabled = true; btn.querySelector('span').textContent = 'Preparing PDF…'; }

  try {
    const { PDFDocument, StandardFonts, rgb } = await import('https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/+esm');
    const pdf = await PDFDocument.create();
    const page = pdf.addPage([595.28, 841.89]);
    const font = await pdf.embedFont(StandardFonts.Helvetica);
    const bold = await pdf.embedFont(StandardFonts.HelveticaBold);
    const form = pdf.getForm();

    const navy = rgb(0.05, 0.17, 0.27);
    const orange = rgb(0.94, 0.55, 0.17);
    const slate = rgb(0.12, 0.16, 0.23);
    const grey = rgb(0.39, 0.45, 0.54);
    const lineClr = rgb(0.84, 0.88, 0.92);
    const softBg = rgb(0.97, 0.98, 0.99);
    const zebraBg = rgb(0.985, 0.99, 0.996);
    const white = rgb(1, 1, 1);

    const txt = (t, x, yy, size = 10, f = font, color = slate) =>
      page.drawText(String(t || '').replace(/[^\x20-\x7E\u00A0-\u00FF\u2022\u2013\u2014]/g, ''), { x, y: yy, size, font: f, color });

    page.drawRectangle({ x: 0, y: 0, width: 595.28, height: 841.89, color: white });
    page.drawRectangle({ x: 0, y: 836.89, width: 595.28, height: 5, color: navy });
    page.drawRectangle({ x: 0, y: 0, width: 595.28, height: 5, color: navy });

    let logoLoaded = false;
    try {
      const resp = await fetch(@json(asset('images/pullani-logo.png')));
      if (resp.ok) {
        const pngBytes = await resp.arrayBuffer();
        const logoImg = await pdf.embedPng(pngBytes);
        const dims = logoImg.scaleToFit(148, 46);
        page.drawImage(logoImg, { x: 34, y: 822 - dims.height, width: dims.width, height: dims.height });
        logoLoaded = true;
      }
    } catch (_) {}

    if (!logoLoaded) {
      txt('PULLANI HOLIDAYS', 34, 796, 20, bold, navy);
    }
    txt('TRAVEL & HOLIDAY SERVICES', 35, 762, 7.8, bold, orange);

    const rightTitle = 'TRAVEL CHECKLIST';
    const titleW = bold.widthOfTextAtSize(rightTitle, 17);
    txt(rightTitle, 561 - titleW, 801, 17, bold, navy);

    const badgeText = type === 'international' ? 'INTERNATIONAL TOUR' : 'DOMESTIC TOUR';
    const badgeW = bold.widthOfTextAtSize(badgeText, 7.5) + 16;
    page.drawRectangle({
      x: 561 - badgeW,
      y: 778,
      width: badgeW,
      height: 16,
      color: rgb(1, 0.95, 0.90),
      borderColor: orange,
      borderWidth: 0.7,
    });
    txt(badgeText, 561 - badgeW + 8, 783, 7.5, bold, rgb(0.76, 0.35, 0.05));

    const genLine = 'Generated: ' + new Date().toISOString().slice(0, 10);
    const genW = font.widthOfTextAtSize(genLine, 8);
    txt(genLine, 561 - genW, 763, 8, font, grey);

    page.drawLine({ start: { x: 34, y: 749 }, end: { x: 561, y: 749 }, thickness: 2.2, color: orange });

    page.drawRectangle({
      x: 34,
      y: 668,
      width: 527,
      height: 68,
      color: softBg,
      borderColor: lineClr,
      borderWidth: 0.9,
    });
    page.drawRectangle({ x: 34, y: 668, width: 3.5, height: 68, color: orange });

    txt('TRAVELLER NAME', 48, 721, 7, bold, grey);
    txt(String(c.full_name || '').slice(0, 34), 48, 706, 11, bold, navy);
    txt('DESTINATION / TOUR', 48, 690, 7, bold, grey);
    txt(String(b.package_description || 'Holiday booking').slice(0, 42), 48, 677, 8.8, font, slate);

    txt('BOOKING REFERENCE', 318, 721, 7, bold, grey);
    txt(b.ref, 318, 706, 11, bold, navy);
    txt('TRAVEL DATES', 318, 690, 7, bold, grey);
    txt(`${b.travel_start_date || 'To be confirmed'}  to  ${b.travel_end_date || 'TBC'}`, 318, 677, 8.8, font, slate);

    let y = 650;
    const groups = type === 'international'
      ? [
          ['PASSPORT & VISA', ['Passport copy received', 'Passport validity checked (min. 6 months)', 'Visa application / approval checked', 'Passport-size photographs received', 'Travel insurance confirmed']],
          ['TRAVEL ARRANGEMENTS', ['International flight tickets checked', 'Hotel confirmations checked', 'Airport transfers confirmed', 'Currency / forex guidance shared', 'International roaming guidance shared', 'Final itinerary and vouchers shared', 'Emergency contacts shared', 'Customer briefed on immigration & baggage rules']]
        ]
      : [
          ['TRAVEL DOCUMENTS & ARRANGEMENTS', ['Government photo ID ready (Aadhaar / Passport / DL)', 'Passenger names verified against ID', 'Flight / train tickets checked', 'Hotel confirmations checked', 'Airport / station transfers confirmed', 'Travel insurance details (if arranged)', 'Final itinerary & vouchers shared', 'Emergency contact details shared', 'Special requests reconfirmed', 'Departure reporting instructions reviewed']]
        ];

    let idx = 0;
    const rowH = 22;
    const headH = 21;

    for (const [heading, items] of groups) {
      const boxTop = y;
      const boxH = headH + items.length * rowH;

      page.drawRectangle({ x: 34, y: boxTop - headH, width: 527, height: headH, color: navy });
      txt(heading, 45, boxTop - 14, 8.8, bold, white);
      const cntTxt = `${items.length} ITEMS`;
      const cntW = bold.widthOfTextAtSize(cntTxt, 7.5);
      txt(cntTxt, 550 - cntW, boxTop - 13.5, 7.5, bold, rgb(0.80, 0.85, 0.91));

      let rowY = boxTop - headH;
      items.forEach((item, rIdx) => {
        const bg = rIdx % 2 === 1 ? zebraBg : white;
        page.drawRectangle({ x: 34, y: rowY - rowH, width: 527, height: rowH, color: bg });
        if (rIdx < items.length - 1) {
          page.drawLine({ start: { x: 44, y: rowY - rowH }, end: { x: 551, y: rowY - rowH }, thickness: 0.5, color: rgb(0.92, 0.94, 0.96) });
        }

        const cb = form.createCheckBox(`check_${idx++}`);
        cb.addToPage(page, {
          x: 47,
          y: rowY - 16.5,
          width: 11.5,
          height: 11.5,
          borderWidth: 1,
          borderColor: rgb(0.58, 0.64, 0.72),
          backgroundColor: white,
        });
        txt(item, 68, rowY - 14, 9.2, font, slate);
        rowY -= rowH;
      });

      page.drawRectangle({
        x: 34,
        y: boxTop - boxH,
        width: 527,
        height: boxH,
        borderColor: lineClr,
        borderWidth: 0.8,
      });

      y = boxTop - boxH - 14;
    }

    const noteBody = note || 'Please double-check passenger name spellings against Government ID/Passport, arrive early for departure, and keep digital copies of your hotel vouchers and emergency numbers handy.';
    const words = noteBody.split(/\s+/);
    const lines = [];
    let curr = '';
    for (const w of words) {
      const test = curr ? curr + ' ' + w : w;
      if (font.widthOfTextAtSize(test, 8.5) > 495) {
        if (curr) lines.push(curr);
        curr = w;
      } else {
        curr = test;
      }
    }
    if (curr) lines.push(curr);
    const shownLines = lines.slice(0, 4);
    const noteBoxH = 26 + shownLines.length * 12;
    const noteY = Math.max(90, y - noteBoxH);

    page.drawRectangle({
      x: 34,
      y: noteY,
      width: 527,
      height: noteBoxH,
      color: rgb(1, 0.97, 0.93),
      borderColor: rgb(0.99, 0.84, 0.67),
      borderWidth: 0.8,
    });
    page.drawRectangle({ x: 34, y: noteY, width: 3.5, height: noteBoxH, color: orange });
    txt(note ? 'IMPORTANT NOTE FOR TRAVELLER' : 'PRE-DEPARTURE TRAVEL TIP', 46, noteY + noteBoxH - 14, 7.8, bold, rgb(0.76, 0.35, 0.05));
    shownLines.forEach((ln, li) => {
      txt(ln, 46, noteY + noteBoxH - 28 - li * 12, 8.5, font, rgb(0.28, 0.33, 0.41));
    });

    page.drawLine({ start: { x: 34, y: 74 }, end: { x: 561, y: 74 }, thickness: 0.9, color: lineClr });
    txt('PULLANI HOLIDAYS  —  WE PLAN. YOU EXPLORE. YOU MAKE MEMORIES.', 34, 57, 8.2, bold, navy);
    txt('280/281, Second Floor, Viraj Trade Centre, Jail Road, Nashik Road, Nashik', 34, 44, 7.6, font, grey);
    txt('Helpline: 9960000083  |  8669992866  |  0253 2945055', 34, 31, 7.6, font, grey);

    const webTxt = 'www.pullaniholidays.com  •  pullaniholidays@gmail.com';
    const webW = font.widthOfTextAtSize(webTxt, 7.8);
    txt(webTxt, 561 - webW, 31, 7.8, font, navy);

    const bytes = await pdf.save();
    const blob = new Blob([bytes], { type: 'application/pdf' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Pullani_Holidays_Checklist_${b.ref.replace(/[^a-z0-9_-]/gi, '_')}.pdf`;
    a.click();
    setTimeout(() => URL.revokeObjectURL(url), 30000);
    clMsg('Interactive checklist PDF generated. Attach the downloaded PDF when messaging the customer.', 'ok');
  } catch (e) {
    clMsg('Could not generate PDF: ' + e.message);
  } finally {
    if (btn) { btn.disabled = false; btn.querySelector('span').textContent = 'Generate fillable PDF'; }
  }
};
</script>
@endpush
