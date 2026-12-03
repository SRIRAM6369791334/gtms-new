{{--
  Step 1 customer for DGPS / Drone: "Existing customer" (Customer Unique ID lookup,
  details shown) or "New customer" (typed here; created on save by
  App\Support\NewCustomerFromRequest). Wraps the wizard's existing lookup box (.dg-lookup).
  Params: $customers (id, customer_name, company_name, mimas_no, mobile_num, email, address)
--}}
@php
  $cmMode = old('customer_mode', 'existing');
  $cmErr = fn ($k) => $errors->first($k);
  $cmDetails = $customers->mapWithKeys(fn ($c) => [$c->id => [
      'name' => $c->customer_name, 'company' => $c->company_name, 'mimas' => $c->mimas_no,
      'phone' => $c->mobile_num, 'email' => $c->email, 'address' => $c->address,
  ]])->all();
@endphp
<div class="d-flex flex-wrap gap-3 mb-2" role="radiogroup" aria-label="Customer">
  <div class="form-check">
    <input class="form-check-input" type="radio" name="customer_mode" id="cm_existing" value="existing" @checked($cmMode !== 'new')>
    <label class="form-check-label fw-semibold" for="cm_existing">Existing customer (Customer Unique ID)</label>
  </div>
  <div class="form-check">
    <input class="form-check-input" type="radio" name="customer_mode" id="cm_new" value="new" @checked($cmMode === 'new')>
    <label class="form-check-label fw-semibold" for="cm_new">New customer</label>
  </div>
</div>

{{-- details of the customer found by the Unique ID --}}
<div class="cm-details small rounded-3 border p-2 px-3 mb-3 d-none" id="cm_details" aria-live="polite"></div>

<div class="cm-new p-3 rounded-3 border mb-3 {{ $cmMode === 'new' ? '' : 'd-none' }}" id="cm_new_box">
  <div class="small text-muted mb-2"><i class="bi bi-person-plus me-1"></i>The customer is created automatically when you save this step.</div>
  <div class="row g-2">
    @foreach([
      ['new_customer_name', 'Customer / Proprietor Name', true, 'text', 'col-md-6'],
      ['new_company_name', 'Company Name', false, 'text', 'col-md-6'],
      ['new_mobile', 'Mobile', true, 'tel', 'col-md-4'],
      ['new_email', 'Email', false, 'email', 'col-md-4'],
      ['new_mimas_no', 'Customer Unique ID (optional)', false, 'text', 'col-md-4'],
      ['new_secondary_name', 'Secondary Contact', false, 'text', 'col-md-6'],
      ['new_secondary_mobile', 'Secondary Mobile', false, 'tel', 'col-md-6'],
      ['new_address', 'Address', false, 'text', 'col-12'],
    ] as [$n, $l, $req, $t, $col])
      <div class="{{ $col }}">
        <label class="form-label small fw-semibold mb-1" for="cm_{{ $n }}">{{ $l }} @if($req)<span class="text-danger">*</span>@endif</label>
        <input type="{{ $t }}" class="form-control form-control-sm {{ $cmErr($n) ? 'is-invalid' : '' }} {{ $n === 'new_mimas_no' ? 'text-uppercase' : '' }}" name="{{ $n }}" id="cm_{{ $n }}"
               value="{{ old($n) }}" maxlength="{{ $t === 'tel' ? 10 : 255 }}" @if($t === 'tel') inputmode="numeric" @endif>
        @if($cmErr($n))<div class="invalid-feedback d-block">{{ $cmErr($n) }}</div>@endif
      </div>
    @endforeach
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const DETAILS = @json($cmDetails);
  const lookup = document.querySelector('.dg-lookup'), newBox = document.getElementById('cm_new_box'), card = document.getElementById('cm_details');
  const hid = document.getElementById('dg_customer_id');
  const esc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const mode = () => (document.querySelector('[name="customer_mode"]:checked') || {}).value || 'existing';
  const showCard = () => {
    const d = hid && DETAILS[hid.value];
    if (mode() !== 'existing' || !d) { card.classList.add('d-none'); return; }
    const row = (k, v) => v ? '<div class="col-sm-6"><span class="text-muted">' + k + ':</span> <strong>' + esc(v) + '</strong></div>' : '';
    card.innerHTML = '<div class="row g-1">' + row('Name', d.name) + row('Company', d.company) + row('Unique ID', d.mimas) + row('Mobile', d.phone) + row('Email', d.email) + row('Address', d.address) + '</div>';
    card.classList.remove('d-none');
  };
  const sync = () => {
    const isNew = mode() === 'new';
    if (lookup) lookup.classList.toggle('d-none', isNew);
    newBox.classList.toggle('d-none', !isNew);
    if (isNew && hid) hid.value = '';
    showCard();
  };
  document.querySelectorAll('[name="customer_mode"]').forEach((r) => r.addEventListener('change', sync));
  // the wizard's lookup sets the hidden customer_id; refresh the card when it changes
  const search = document.getElementById('dg_cust_search');
  ['change', 'input'].forEach((ev) => search && search.addEventListener(ev, () => setTimeout(showCard, 0)));
  if (lookup) lookup.classList.toggle('d-none', mode() === 'new');
  setTimeout(showCard, 0);
});
</script>
