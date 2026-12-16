@extends('layouts.app')

@section('title', 'Customer Communication | Pullani Holidays CRM 7')
@section('page-title', 'Customer Communication')

@section('content')
<div class="page-hero">
<div>
<span class="hero-badge">Messaging Hub · WhatsApp / SMS / Email</span>
<h1>Customer Communication</h1>
<div class="muted">Prepare branded WhatsApp updates and open a ready-to-send message directly from customer, booking, payment or invoice records.</div>
</div>
<span class="pill">6 Ready Templates</span>
</div>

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
<textarea id="cm_message" rows="8" placeholder="Select a customer above to generate a branded Pullani Holidays update…"></textarea>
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
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
</div>
<div>
<h3>How customer messaging works</h3>
<small>Quick guide for WhatsApp, SMS &amp; Email</small>
</div>
</div>
</div>

<div class="tool-card-body">
<div class="channel-card">
<div class="channel-ico tone-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
<div><b>WhatsApp</b><span>Opens WhatsApp with the customer's number and prepared message. Quick WhatsApp buttons are also available on each customer, booking, payment and invoice row.</span></div>
</div>
<div class="channel-card">
<div class="channel-ico tone-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg></div>
<div><b>SMS</b><span>Opens the phone's messaging app with the message prefilled.</span></div>
</div>
<div class="channel-card" style="margin-bottom:0">
<div class="channel-ico tone-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><path d="M22 6l-10 7L2 6"/></svg></div>
<div><b>Email</b><span>Opens the customer's email app with a prepared subject and message.</span></div>
</div>

<div class="tool-note"><b>Automatic sending is not activated yet.</b> These buttons hand the message to your WhatsApp app for you to review and send. Sending automatically from the CRM requires WhatsApp Business Platform, an SMS gateway and an email provider, plus secure server-side credentials and customer consent.</div>
<p class="muted" style="font-size:13px;margin:12px 0 0">For PDFs, first generate the checklist or invoice, then attach the downloaded file in WhatsApp or email.</p>
</div>
</section>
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

function cmMsg(s, kind = 'err') {
  $('cm_msg').innerHTML = `<div class="msg ${kind === 'ok' ? 'ok' : 'err'}">${esc(s)}</div>`;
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
</script>
@endpush
