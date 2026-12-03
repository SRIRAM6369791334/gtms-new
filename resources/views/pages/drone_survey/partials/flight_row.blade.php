@php
  /** One flight row. $i = index (or __I__ in the JS template), $row = values, $errors = validation bag */
  $e = fn ($f) => ($i === '__I__') ? null : $errors->first("flights.$i.$f");
  $v = fn ($f) => $row[$f] ?? '';
@endphp
<div class="dr-flight-row">
  <div class="d-flex align-items-center justify-content-between mb-2">
    <span class="d-flex align-items-center gap-2"><span class="dr-flight-index"></span><span class="dr-flight-caption">Flight</span></span>
    <button type="button" class="btn dr-flight-remove" title="Remove this flight"><i class="bi bi-trash3-fill"></i></button>
  </div>
  <div class="row g-3">
    <div class="col-md-4">
      <label class="form-label fw-bold text-navy">Flight Date <span class="text-danger">*</span></label>
      <input type="date" class="form-control {{ $e('flight_date') ? 'is-invalid' : '' }}" data-f="flight_date" name="flights[{{ $i }}][flight_date]" value="{{ $v('flight_date') }}">
      @if($e('flight_date'))<div class="invalid-feedback d-block">{{ $e('flight_date') }}</div>@endif
    </div>
    <div class="col-md-4">
      <label class="form-label fw-bold text-navy">Drone Pilot Name <span class="text-danger">*</span></label>
      <input class="form-control {{ $e('drone_pilot_name') ? 'is-invalid' : '' }}" data-f="drone_pilot_name" name="flights[{{ $i }}][drone_pilot_name]" maxlength="255" value="{{ $v('drone_pilot_name') }}">
      @if($e('drone_pilot_name'))<div class="invalid-feedback d-block">{{ $e('drone_pilot_name') }}</div>@endif
    </div>
    <div class="col-md-4">
      <label class="form-label fw-bold text-navy">Pilot RPC No. (DGCA)</label>
      <input class="form-control font-monospace" data-f="pilot_rpc_no" name="flights[{{ $i }}][pilot_rpc_no]" maxlength="100" value="{{ $v('pilot_rpc_no') }}">
    </div>
    <div class="col-md-4">
      <label class="form-label fw-bold text-navy">Drone UIN No.</label>
      <input class="form-control font-monospace" data-f="drone_uin_no" name="flights[{{ $i }}][drone_uin_no]" maxlength="100" value="{{ $v('drone_uin_no') }}">
    </div>
    <div class="col-md-4">
      <label class="form-label fw-bold text-navy">Drone Model</label>
      <input class="form-control" data-f="drone_model" name="flights[{{ $i }}][drone_model]" maxlength="255" value="{{ $v('drone_model') }}">
    </div>
    <div class="col-md-2">
      <label class="form-label fw-bold text-navy">Altitude (m)</label>
      <input type="number" step="0.01" min="0" class="form-control {{ $e('altitude_meters') ? 'is-invalid' : '' }}" data-f="altitude_meters" name="flights[{{ $i }}][altitude_meters]" value="{{ $v('altitude_meters') }}">
      @if($e('altitude_meters'))<div class="invalid-feedback d-block">{{ $e('altitude_meters') }}</div>@endif
    </div>
    <div class="col-md-2">
      <label class="form-label fw-bold text-navy">GSD (cm/px)</label>
      <input type="number" step="0.01" min="0" class="form-control {{ $e('gsd_cm_px') ? 'is-invalid' : '' }}" data-f="gsd_cm_px" name="flights[{{ $i }}][gsd_cm_px]" value="{{ $v('gsd_cm_px') }}">
      @if($e('gsd_cm_px'))<div class="invalid-feedback d-block">{{ $e('gsd_cm_px') }}</div>@endif
    </div>
  </div>
</div>
