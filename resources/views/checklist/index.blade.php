@extends('layouts.app')

@section('title', 'Customer Travel Checklist | Pullani Holidays CRM 7')
@section('page-title', 'Customer Travel Checklist')

@section('content')
<div class="page-hero">
<div>
<span class="hero-badge">Interactive Fillable PDF</span>
<h1>Customer Travel Checklist</h1>
<div class="muted">Create a branded, interactive PDF customers can tick on their phone or computer.</div>
</div>
<span class="pill">Domestic &amp; International</span>
</div>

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
<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg><span>Pullani Holidays branded checklist with company contacts</span></li>
<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg><span>Customer, booking reference &amp; travel dates pre-filled</span></li>
<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></svg><span>Interactive PDF checkboxes customers can tick &amp; save</span></li>
</ul>

<div class="checklist-preview-box" id="clPreviewBox"></div>

<div class="tool-note">After downloading, attach the PDF in WhatsApp or email from the Customer Communication screen. The customer can tick the boxes using a PDF reader that supports form fields.</div>
</div>
</section>
</div>
@endsection

@push('scripts')
@php
$clCustomers = $customers->map(fn($c) => ['id' => $c->id, 'full_name' => $c->full_name, 'phone' => $c->phone])->values();
$clBookings = $bookings->map(fn($b) => [
    'id' => $b->id,
    'customer_id' => $b->customer_id,
    'ref' => $b->referenceLabel(),
    'package_description' => $b->package_description,
    'travel_start_date' => $b->travel_start_date,
    'travel_end_date' => $b->travel_end_date,
])->values();
@endphp
<script>
const CL_CUSTOMERS = @json($clCustomers);
const CL_BOOKINGS = @json($clBookings);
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

function clMsg(s, kind = 'err') {
  $('cl_msg').innerHTML = `<div class="msg ${kind === 'ok' ? 'ok' : 'err'}">${esc(s)}</div>`;
}

window.checklistCustomerChanged = () => {
  const cid = $('cl_customer').value;
  const filtered = CL_BOOKINGS.filter(b => !cid || b.customer_id === cid);
  $('cl_booking').innerHTML = '<option value="">Select booking…</option>' + filtered.map(b =>
    `<option value="${esc(b.id)}">${esc(b.ref)} · ${esc(b.package_description || 'Travel booking')}</option>`
  ).join('');
};

window.generateCustomerChecklistPDF = async () => {
  const cid = $('cl_customer').value, bid = $('cl_booking').value;
  const c = CL_CUSTOMERS.find(x => x.id === cid);
  const b = CL_BOOKINGS.find(x => x.id === bid);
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
    const navy = rgb(0.08, 0.16, 0.25), orange = rgb(0.94, 0.48, 0.13), grey = rgb(0.36, 0.41, 0.47);
    let y = 800;
    const txt = (t, x, yy, size = 10, f = font, color = navy) => page.drawText(String(t || ''), { x, y: yy, size, font: f, color });

    page.drawRectangle({ x: 0, y: 0, width: 595.28, height: 841.89, color: rgb(1, 1, 1) });
    page.drawRectangle({ x: 0, y: 770, width: 595.28, height: 71.89, color: navy });
    txt('PULLANI HOLIDAYS', 38, 808, 21, bold, rgb(1, 1, 1));
    txt('WE PLAN. YOU EXPLORE. YOU MAKE MEMORIES.', 39, 789, 8, font, rgb(1, 0.78, 0.55));
    txt('CUSTOMER TRAVEL CHECKLIST', 38, 742, 17, bold, orange);
    txt('Your journey, thoughtfully prepared.', 38, 724, 9, font, grey);

    page.drawRectangle({ x: 35, y: 650, width: 525, height: 56, color: rgb(0.96, 0.97, 0.98), borderColor: rgb(0.88, 0.9, 0.93), borderWidth: 0.7 });
    txt('CUSTOMER', 47, 689, 7, bold, grey); txt(c.full_name, 47, 674, 11, bold);
    txt('BOOKING REFERENCE', 300, 689, 7, bold, grey); txt(b.ref, 300, 674, 11, bold);
    txt('DESTINATION / TOUR', 47, 659, 7, bold, grey); txt((b.package_description || 'Holiday booking').slice(0, 54), 160, 659, 8, font);
    txt('TRAVEL DATES', 300, 659, 7, bold, grey); txt(`${b.travel_start_date || 'TBC'} to ${b.travel_end_date || 'TBC'}`, 390, 659, 8, font);
    y = 625;

    const groups = type === 'international'
      ? [
          ['PASSPORT & VISA', ['Passport copy received', 'Passport validity checked', 'Visa application / approval checked', 'Passport-size photographs received', 'Travel insurance confirmed']],
          ['TRAVEL ARRANGEMENTS', ['International flight tickets checked', 'Hotel confirmations checked', 'Airport transfers confirmed', 'Currency / forex guidance shared', 'International roaming guidance shared', 'Final itinerary and vouchers shared', 'Emergency contacts shared', 'Customer briefed on immigration and baggage rules']]
        ]
      : [
          ['TRAVEL DOCUMENTS', ['Government photo ID (where required)', 'Passenger names checked against ID', 'Flight / train tickets checked', 'Hotel confirmations checked', 'Airport / station transfers confirmed', 'Travel insurance details (if arranged)', 'Final itinerary shared', 'Emergency contact details shared', 'Special requests reconfirmed', 'Customer briefed on departure']]
        ];

    let idx = 0;
    for (const [heading, items] of groups) {
      if (y < 170) { txt('Please continue the remaining checklist with your travel coordinator.', 38, y, 8, font, grey); break; }
      page.drawRectangle({ x: 35, y: y - 8, width: 525, height: 19, color: rgb(0.96, 0.97, 0.98) });
      txt(heading, 45, y - 2, 9, bold, navy);
      y -= 30;
      for (const item of items) {
        const cb = form.createCheckBox(`check_${idx++}`);
        cb.addToPage(page, { x: 47, y: y - 2, width: 11, height: 11, borderWidth: 1, borderColor: grey, backgroundColor: rgb(1, 1, 1) });
        txt(item, 67, y, 9, font);
        y -= 19;
      }
      y -= 10;
    }

    if (note) {
      txt('ADDITIONAL NOTE', 38, Math.max(115, y - 3), 8, bold, orange);
      txt(note.slice(0, 100), 38, Math.max(98, y - 20), 8, font, grey);
    }

    page.drawLine({ start: { x: 35, y: 70 }, end: { x: 560, y: 70 }, thickness: 0.7, color: rgb(0.88, 0.9, 0.93) });
    txt('Need assistance? Pullani Holidays', 38, 53, 9, bold);
    txt('9960000083  |  8669992866  |  0253 2945055', 38, 39, 8, font, grey);
    txt('pullaniholidays@gmail.com  •  www.pullaniholidays.com', 38, 26, 8, font, grey);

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
