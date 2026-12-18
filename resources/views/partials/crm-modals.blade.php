@php
$csrf = csrf_token();
$modalCustomers = ($customers ?? collect())->map(fn($c) => ['id' => $c->id, 'full_name' => $c->full_name])->values();
$modalPackages = ($packages ?? collect())->map(fn($p) => ['id' => $p->id, 'package_name' => $p->package_name])->values();
$modalBookings = ($bookings ?? collect())->map(fn($b) => [
    'id' => $b->id,
    'label' => $b->referenceLabel().($b->relationLoaded('customer') && $b->customer ? ' · '.$b->customer->full_name : ''),
])->values();
$modalVendors = ($vendors ?? collect())->map(fn($v) => ['id' => $v->id, 'vendor_name' => $v->vendor_name])->values();
$modalTaxSetting = $taxSetting ?? $tax ?? \App\Models\CrmTaxSetting::first();
$modalGstRulesCollection = $gstRules ?? \App\Models\GstRule::where('is_active', true)->orderByDesc('is_default')->orderBy('rate')->get();
$modalGstRules = $modalGstRulesCollection->map(fn($g) => ['id' => $g->id, 'name' => $g->name, 'rate' => (float) $g->rate, 'hsn_sac' => $g->hsn_sac, 'is_default' => (bool) $g->is_default])->values();
$modalGstEnabled = (bool) ($modalTaxSetting?->gst_enabled ?? false);
@endphp
<script>
window.CRM_CSRF = @json($csrf);
window.CRM_CHECK_REF_URL = @json(route('transaction-reference.check'));
window.CRM_LOOKUPS = {
  customers: @json($modalCustomers),
  packages: @json($modalPackages),
  bookings: @json($modalBookings),
  vendors: @json($modalVendors)
};
window.CRM_GST_RULES = @json($modalGstRules);
window.CRM_GST_ENABLED = @json($modalGstEnabled);
window.CRM_ROUTES = {
  leads: @json(route('leads.store')),
  customers: @json(route('customers.store')),
  packages: @json(route('packages.store')),
  bookings: @json(route('bookings.store')),
  payments: @json(route('payments.store')),
  vendors: @json(route('vendors.store')),
  vendor_transactions: @json(route('vendor-transactions.store')),
  expenses: @json(route('expenses.store')),
  invoices: @json(route('invoices.store'))
};
window.CRM_PLACEHOLDERS = {
  customer_name:'e.g. Rahul Sharma',
  full_name:'e.g. Priya Patil',
  vendor_name:'e.g. Taj Travels & Holidays',
  contact_person:'e.g. Amit Kulkarni',
  phone:'+91 98765 43210',
  email:'name@example.com',
  city:'e.g. Nashik',
  destination:'e.g. Dubai 5N / 6D Family Tour',
  package_name:'e.g. Kerala Honeymoon 5N/6D',
  duration:'e.g. 5 Nights / 6 Days',
  passenger_count:'e.g. 2',
  estimated_value:'0.00',
  selling_price:'0.00',
  total_amount:'0.00',
  discount:'0.00',
  amount:'0.00',
  booking_reference:'e.g. PH-2026-101',
  flight_name:'e.g. IndiGo 6E-1421 / Emirates EK-501',
  flight_pnr:'e.g. AB12CD',
  flight_sector:'e.g. Mumbai (BOM) -> Dubai (DXB) · 10:30 AM',
  invoice_number:'e.g. INV-2026-001',
  transaction_reference:'UTR / Cheque / Reference No.',
  reference:'Bill / Receipt / UTR Reference',
  category:'e.g. Office Rent, Marketing, Staff',
  description:'Brief description of transaction',
  address:'Street, landmark, postal code',
  package_description:'Tour itinerary, hotel & flight inclusions…',
  remarks:'Customer preferences, budget, hotel star rating…',
  follow_up_history:'15 Dec: Called customer, shared quotation…',
  notes:'Internal remarks or special instructions…'
};
window.CRM_DEFS = {
  leads:{
    title:'Leads',
    subtitle:'Capture enquiry details, travel dates & follow-up status',
    sections:{customer_name:'Customer Contact',destination:'Trip & Enquiry Details',status:'Pipeline & Follow-up',remarks:'Notes & History'},
    fields:[['customer_name','Customer name','text',1],['phone','Mobile number','tel',1],['email','Email','email'],['city','City','text'],['destination','Destination / package','text',1],['travel_date','Expected travel date','date'],['passenger_count','Number of travellers','number'],['trip_type','Trip type','select',0,['Family','Couple','Group','Corporate','Individual','Other']],['lead_source','Enquiry source','select',0,['Website','WhatsApp','Instagram','Facebook','Google','Reference','Walk-in','Phone Call','Other']],['estimated_value','Estimated value (₹)','number'],['status','Lead status','select',1,['New','Contacted','Interested','Quotation Sent','Follow-up','Converted','Lost']],['priority','Priority','select',1,['Hot','Warm','Cold']],['next_follow_up','Next follow-up date','date',0,null,1],['remarks','Remarks / requirements','textarea'],['follow_up_history','Follow-up history (add dated notes)','textarea']]
  },
  customers:{
    title:'Customers',
    subtitle:'Traveller profile & contact information',
    fields:[['full_name','Full name','text',1],['phone','Phone','tel'],['email','Email','email'],['city','City','text'],['address','Address','textarea'],['notes','Notes','textarea']]
  },
  packages:{
    title:'Travel packages',
    subtitle:'Configure reusable holiday packages & pricing',
    fields:[['package_name','Package name','text',1],['destination','Destination','text'],['duration','Duration','text'],['selling_price','Selling price (₹)','number',1],['active','Active package (available for bookings)','checkbox',0,null,1],['description','Description','textarea']]
  },
  bookings:{
    title:'Bookings',
    subtitle:'Link customer, tour type, flight schedule, pricing & status',
    sections:{customer_id:'Customer & Tour',travel_start_date:'Travel Schedule',flight_name:'Flight Schedule',total_amount:'Pricing & Notes'},
    fields:[['customer_id','Customer','customer',1],['package_id','Package','package'],['booking_reference','Booking reference','text'],['booking_date','Booking date','date',1],['tour_type','Tour Type (International / Domestic)','select',1,['Domestic','International'],1],['travel_start_date','Travel start date','date'],['travel_end_date','Travel end date','date'],['passenger_count','Passengers','number',1],['booking_status','Status','select',1,['Enquiry','Confirmed','On Tour','Completed','Cancelled']],['package_description','Package / tour details','textarea'],['flight_name','Flight name / airline','text'],['flight_pnr','PNR number','text'],['flight_departure_date','Departure date (Going)','date'],['flight_return_date','Return date (Coming)','date'],['flight_sector','Flight route / timing','text',0,null,1],['total_amount','Total amount (₹)','number',1],['discount','Discount (₹)','number'],['notes','Notes','textarea']]
  },
  payments:{
    title:'Payments',
    subtitle:'Record customer receipt against a booking',
    fields:[['booking_id','Booking','booking',1],['payment_date','Payment date','date',1],['amount','Amount (₹)','number',1],['payment_method','Payment method','select',0,['Cash','UPI','Bank Transfer','Card','Cheque','Other']],['transaction_reference','Transaction reference','text',0,null,1],['notes','Notes','textarea']]
  },
  vendors:{
    title:'Vendors',
    subtitle:'Supplier / hotel / airline partner contact details',
    fields:[['vendor_name','Vendor name','text',1],['contact_person','Contact person','text'],['phone','Phone','tel'],['email','Email','email'],['city','City','text',0,null,1],['address','Address','textarea'],['notes','Notes','textarea']]
  },
  vendor_transactions:{
    title:'Vendor transactions',
    subtitle:'Track vendor package costs & supplier payments',
    fields:[['vendor_id','Vendor','vendor',1],['booking_id','Related booking','booking'],['transaction_type','Transaction type','select',1,['Purchase / Package Cost','Payment to Vendor']],['transaction_date','Date','date',1],['amount','Amount (₹)','number',1],['payment_method','Payment method','select',0,['Cash','UPI','Bank Transfer','Card','Cheque','Other']],['reference','Reference','text',0,null,1],['description','Description','textarea']]
  },
  expenses:{
    title:'Business expenses',
    subtitle:'Log booking-specific or general office operational expenses',
    fields:[['expense_date','Expense date','date',1],['booking_id','Booking ID (Optional)','booking'],['category','Category','text',1],['description','Description','text',1],['amount','Amount (₹)','number',1],['payment_method','Payment method','select',0,['Cash','UPI','Bank Transfer','Card','Cheque','Other']],['reference','Reference','text',0,null,1],['notes','Notes','textarea']]
  },
  invoices:{
    title:'Invoices',
    subtitle:'Build itemized travel invoice with discount & payment info',
    fields:[['invoice_number','Invoice number','text',1],['booking_id','Booking','booking',1],['invoice_date','Invoice date','date',1],['due_date','Due date','date'],['description','Description','textarea'],['invoice_amount','Invoice amount (₹)','number',1],['notes','Notes','textarea']]
  }
};

window.parseInvoiceDescription = s => {
  try { if (String(s || '').startsWith('PHINV1:')) return JSON.parse(String(s).slice(7)); } catch (e) {}
  return {items: [], discount: 0};
};
window.parseInvoiceNotes = s => {
  try { if (String(s || '').startsWith('PHMETA1:')) return JSON.parse(String(s).slice(8)); } catch (e) {}
  return {};
};

window.crmInputHTML = (t, f, r) => {
  const [k, label, type, required, opts, fullSpan] = f;
  let v = r?.[k] ?? '';
  if (!r && type === 'date' && ['booking_date', 'payment_date', 'transaction_date', 'expense_date', 'invoice_date'].includes(k)) {
    v = window.today();
  }
  const star = required ? '<span class="req-star">*</span>' : '';
  const ph = window.CRM_PLACEHOLDERS[k] ? ` placeholder="${esc(window.CRM_PLACEHOLDERS[k])}"` : '';
  const spanClass = (type === 'textarea' || fullSpan) ? 'span2' : '';

  if (type === 'customer' || type === 'booking' || type === 'package' || type === 'vendor') {
    const arr = type === 'customer' ? window.CRM_LOOKUPS.customers
      : type === 'booking' ? window.CRM_LOOKUPS.bookings
      : type === 'package' ? window.CRM_LOOKUPS.packages
      : window.CRM_LOOKUPS.vendors;
    return `<div class="field ${spanClass}"><label>${label}${star}</label><select id="f_${k}" name="${k}" ${required ? 'required' : ''}><option value="">Select…</option>${arr.map(x => `<option value="${esc(x.id)}" ${v === x.id ? 'selected' : ''}>${esc(type === 'customer' ? x.full_name : type === 'booking' ? x.label : type === 'package' ? x.package_name : x.vendor_name)}</option>`).join('')}</select></div>`;
  }
  if (type === 'select') {
    return `<div class="field ${spanClass}"><label>${label}${star}</label><select id="f_${k}" name="${k}">${opts.map(x => `<option value="${esc(x)}" ${v === x ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select></div>`;
  }
  if (type === 'checkbox') {
    const checked = (v === true || v === 1 || v === '1' || v === '');
    return `<div class="field ${spanClass}"><label style="display:flex;align-items:center;gap:8px;padding:10px 12px;background:#fff;border:1px solid #cbd5e1;border-radius:10px;cursor:pointer"><input id="f_${k}" name="${k}" type="checkbox" value="1" ${checked ? 'checked' : ''}> <span>${label}</span></label></div>`;
  }
  return `<div class="field ${spanClass}"><label>${label}${star}</label>${type === 'textarea' ? `<textarea id="f_${k}" name="${k}"${ph}>${esc(v)}</textarea>` : `<input id="f_${k}" name="${k}" type="${type}" value="${esc(v)}"${ph} ${required ? 'required' : ''} ${type === 'number' ? 'step="0.01" min="0"' : ''}>`}</div>`;
};

window.openForm = (t, record = null, redirectUrl = '') => {
  const d = window.CRM_DEFS[t];
  const r = record;
  const action = r ? `${window.CRM_ROUTES[t]}/${r.id}` : window.CRM_ROUTES[t];
  const methodField = r ? '<input type="hidden" name="_method" value="PUT">' : '';
  const redirectField = redirectUrl ? `<input type="hidden" name="_redirect" value="${esc(redirectUrl)}">` : '';
  const singular = t === 'packages' ? 'Package' : t === 'vendor_transactions' ? 'Vendor Transaction' : t === 'expenses' ? 'Expense' : d.title.slice(0, -1);
  const title = (r ? 'Edit ' : 'Add ') + singular;

  if (t === 'invoices') {
    const parsed = window.parseInvoiceDescription(r?.description);
    const meta = window.parseInvoiceNotes(r?.notes);
    const items = parsed.items?.length ? [...parsed.items] : [{description: r?.description || '', qty: 1, rate: Number(r?.invoice_amount || 0), remarks: ''}];
    while (items.length < 6) items.push({description: '', qty: '', rate: '', remarks: ''});

    const gstRules = Array.isArray(window.CRM_GST_RULES) ? window.CRM_GST_RULES : [];
    const defaultRule = window.CRM_GST_ENABLED ? gstRules.find(g => g.is_default) : null;
    const selectedGstId = r ? String(meta.gst_rule_id || parsed.gst_rule_id || '') : (defaultRule ? String(defaultRule.id) : '');
    const gstOptions = [`<option value="" ${selectedGstId === '' ? 'selected' : ''}>No GST (0%)</option>`]
      .concat(gstRules.map(g => `<option value="${esc(g.id)}" data-rate="${g.rate}" ${String(g.id) === selectedGstId ? 'selected' : ''}>${esc(g.name)} (${g.rate}%)${g.is_default ? ' — Default' : ''}</option>`))
      .join('');

    const body = `<form id="recordForm" method="POST" action="${esc(action)}">
      <input type="hidden" name="_token" value="${esc(window.CRM_CSRF)}">${methodField}${redirectField}
      <div class="modal-scroll">
        <div class="formgrid">
          <div class="modal-section">Invoice Header</div>
          ${window.crmInputHTML(t, d.fields[0], r)}${window.crmInputHTML(t, d.fields[1], r)}${window.crmInputHTML(t, d.fields[2], r)}${window.crmInputHTML(t, d.fields[3], r)}
          <div class="modal-section">Services / Travel Details</div>
        </div>
        <div class="tablewrap modal-table" style="margin:6px 0 14px">
          <table style="min-width:650px">
            <thead><tr><th style="width:52px">S.No.</th><th>Description of Service</th><th style="width:90px">Qty.</th><th style="width:120px">Rate (₹)</th><th>Remarks</th></tr></thead>
            <tbody>${items.slice(0, 6).map((x, i) => `<tr><td><b>${i + 1}</b></td><td><input id="inv_desc_${i}" name="items[${i}][description]" value="${esc(x.description || '')}" placeholder="Service / package"></td><td><input id="inv_qty_${i}" name="items[${i}][qty]" type="number" min="0" step="0.01" value="${esc(x.qty ?? '')}" placeholder="1"></td><td><input id="inv_rate_${i}" name="items[${i}][rate]" type="number" min="0" step="0.01" value="${esc(x.rate ?? '')}" placeholder="0.00"></td><td><input id="inv_rem_${i}" name="items[${i}][remarks]" value="${esc(x.remarks || '')}" placeholder="Optional"></td></tr>`).join('')}</tbody>
          </table>
        </div>
        <div class="formgrid">
          <div class="modal-section">Discount, GST &amp; Payment Details</div>
          <div class="field"><label>Discount (₹)</label><input id="inv_discount" name="discount" type="number" min="0" step="0.01" value="${Number(meta.discount || parsed.discount || 0)}"></div>
          <div class="field"><label>GST Rule</label><select id="inv_gst_rule_id" name="gst_rule_id">${gstOptions}</select></div>
          <div class="field"><label>Payment Mode</label><select id="inv_payment_mode" name="payment_mode">${['','RTGS / NEFT / UPI','Cash','Card','Cheque','Other'].map(x => `<option value="${esc(x)}" ${meta.payment_mode === x ? 'selected' : ''}>${esc(x || 'Select mode…')}</option>`).join('')}</select></div>
          <div class="field"><label>Transaction Reference</label><input id="inv_transaction_reference" name="transaction_reference" value="${esc(meta.transaction_reference || '')}" placeholder="UTR / Ref No."></div>
          <div class="field span2"><label>Additional Notes</label><input id="inv_additional_notes" name="additional_notes" value="${esc(meta.additional_notes || '')}" placeholder="Optional note"></div>
        </div>
        <div class="invoice-preview-bar">
          <div>
            <b>Total Invoice Amount</b>
            <div class="muted" id="invoiceBreakdownPreview" style="font-size:12px">Base: ${money(0)} &middot; GST: ${money(0)}</div>
          </div>
          <strong id="invoiceTotalPreview">${money(r?.invoice_amount || 0)}</strong>
        </div>
        <div id="formMsg"></div>
      </div>
      <div class="modal-foot">
        <span class="muted" style="font-size:12px"><span class="req-star">*</span> Required fields</span>
        <div class="modal-foot-actions">
          <button type="button" class="btn secondary" onclick="window.closeForm()">Cancel</button>
          <button type="submit" class="btn">Save invoice</button>
        </div>
      </div>
    </form>`;

    window.openModal(title, body, d.subtitle);
    const updateTotal = () => {
      let subtotal = 0;
      for (let i = 0; i < 6; i++) subtotal += Number($('inv_qty_' + i).value || 0) * Number($('inv_rate_' + i).value || 0);
      const baseAmount = Math.max(0, subtotal - Number($('inv_discount').value || 0));
      const gstSelect = $('inv_gst_rule_id');
      const selectedOpt = gstSelect?.options[gstSelect.selectedIndex];
      const gstRate = Number(selectedOpt?.getAttribute('data-rate') || 0);
      const gstAmount = Math.round(((baseAmount * gstRate) / 100) * 100) / 100;
      const grandTotal = Math.round((baseAmount + gstAmount) * 100) / 100;
      $('invoiceBreakdownPreview').textContent = `Invoice Amount: ${money(baseAmount)} · GST (${gstRate}%): ${money(gstAmount)}`;
      $('invoiceTotalPreview').textContent = money(grandTotal);
    };
    updateTotal();
    $('recordForm').addEventListener('input', e => { if (e.target.id.startsWith('inv_')) updateTotal(); });
    $('recordForm').addEventListener('change', e => { if (e.target.id.startsWith('inv_')) updateTotal(); });
    $('recordForm').addEventListener('submit', e => {
      let hasItem = false, subtotal = 0;
      for (let i = 0; i < 6; i++) {
        const desc = ($('inv_desc_' + i).value || '').trim();
        const qty = Number($('inv_qty_' + i).value || 0);
        const rate = Number($('inv_rate_' + i).value || 0);
        const rem = ($('inv_rem_' + i).value || '').trim();
        if (desc || qty || rate || rem) { hasItem = true; subtotal += qty * rate; }
      }
      if (!hasItem) { e.preventDefault(); $('formMsg').innerHTML = '<div class="msg err">Enter at least one service line</div>'; return; }
      const discount = Number($('inv_discount').value || 0);
      if (discount > subtotal) { e.preventDefault(); $('formMsg').innerHTML = '<div class="msg err">Discount cannot exceed subtotal</div>'; }
    });
    return;
  }

  const sections = d.sections || {};
  const fieldsHTML = d.fields.map(f => {
    const sec = sections[f[0]] ? `<div class="modal-section">${sections[f[0]]}</div>` : '';
    return sec + window.crmInputHTML(t, f, r);
  }).join('');

  const body = `<form id="recordForm" method="POST" action="${esc(action)}">
    <input type="hidden" name="_token" value="${esc(window.CRM_CSRF)}">${methodField}${redirectField}
    <div class="modal-scroll">
      <div class="formgrid">${fieldsHTML}</div>
      <div id="formMsg"></div>
    </div>
    <div class="modal-foot">
      <span class="muted" style="font-size:12px"><span class="req-star">*</span> Required fields</span>
      <div class="modal-foot-actions">
        <button type="button" class="btn secondary" onclick="window.closeForm()">Cancel</button>
        <button type="submit" class="btn">Save ${esc(singular)}</button>
      </div>
    </div>
  </form>`;
  window.openModal(title, body, d.subtitle || 'Fill in the details below and save');

  const refMap = {
    payments: { inputId: 'f_transaction_reference', ignoreType: 'payment' },
    vendor_transactions: { inputId: 'f_reference', ignoreType: 'vendor_transaction' },
    expenses: { inputId: 'f_reference', ignoreType: 'expense' }
  };
  const refCfg = refMap[t];
  if (refCfg) {
    const form = $('recordForm');
    const refInput = $(refCfg.inputId);
    const msgEl = $('formMsg');
    if (form && refInput) {
      let checkTimer = null;
      let lastPopupKey = '';
      let isDuplicate = false;
      let lastDetail = '';
      let lastCheckedKey = '';

      const setDupState = (dup, msg = '', detail = '', openPopup = false, key = '') => {
        isDuplicate = dup;
        lastDetail = detail;
        refInput.style.borderColor = dup ? '#dc2626' : '';
        refInput.style.background = dup ? '#fef2f2' : '';
        if (msgEl) {
          msgEl.innerHTML = dup
            ? `<div class="msg err">${esc(msg)}${detail ? ' <small style="display:block;margin-top:3px;opacity:.9">' + esc(detail) + '</small>' : ''}</div>`
            : '';
        }
        if (dup && openPopup && key !== lastPopupKey) {
          lastPopupKey = key;
          window.showDuplicateRefPopup(msg, detail, refInput);
        }
        if (!dup) {
          lastPopupKey = '';
        }
      };

      const checkRef = async (openPopupOnDup = true) => {
        const val = (refInput.value || '').trim();
        if (!val) {
          lastCheckedKey = '';
          setDupState(false);
          return false;
        }
        const key = val.toLowerCase();
        const url = `${window.CRM_CHECK_REF_URL}?reference=${encodeURIComponent(val)}&ignore_type=${encodeURIComponent(refCfg.ignoreType)}&ignore_id=${encodeURIComponent(r?.id || '')}`;
        try {
          const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
          const data = await res.json();
          lastCheckedKey = key;
          if ((refInput.value || '').trim().toLowerCase() !== key) return false;
          if (data.duplicate) {
            setDupState(true, data.message || 'This Transaction Reference number is already used. Please change it.', data.detail || '', openPopupOnDup, key);
            return true;
          }
          setDupState(false);
          return false;
        } catch (err) {
          return false;
        }
      };

      refInput.addEventListener('input', () => {
        clearTimeout(checkTimer);
        lastCheckedKey = '';
        const val = (refInput.value || '').trim();
        if (!val) { setDupState(false); return; }
        checkTimer = setTimeout(() => { checkRef(true); }, 450);
      });

      refInput.addEventListener('change', () => {
        clearTimeout(checkTimer);
        checkRef(true);
      });

      form.addEventListener('submit', async e => {
        if (form.dataset.refVerified === '1') return;
        const val = (refInput.value || '').trim();
        if (!val) return;
        e.preventDefault();
        clearTimeout(checkTimer);
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;
        const key = val.toLowerCase();
        const dup = (lastCheckedKey === key && isDuplicate)
          ? true
          : await checkRef(false);
        if (submitBtn) submitBtn.disabled = false;
        if (dup) {
          lastPopupKey = key;
          window.showDuplicateRefPopup(
            'This Transaction Reference number is already used. Please change it.',
            lastDetail,
            refInput
          );
          return;
        }
        form.dataset.refVerified = '1';
        form.submit();
      });
    }
  }
};

window.openVendorPaymentForm = (redirectUrl = '') => {
  window.openForm('vendor_transactions', null, redirectUrl);
  const type = $('f_transaction_type'), booking = $('f_booking_id'), date = $('f_transaction_date');
  if (type) type.value = 'Payment to Vendor';
  if (booking) {
    booking.required = true;
    booking.closest('.field').querySelector('label').innerHTML = 'Related booking <span class="req-star">*</span>';
  }
  if (date && !date.value) date.value = window.today();
  $('modalTitle').textContent = 'Record Vendor Payment';
  if ($('modalSubtitle')) $('modalSubtitle').textContent = 'Log a payment made to a vendor against a booking';
};
</script>
