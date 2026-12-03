@php
  /** One extracted-material row. $i = index (or __I__ in the JS template), $row = values, $errors = validation bag */
  $e = fn ($f) => ($i === '__I__') ? null : $errors->first("extractions.$i.$f");
  $v = fn ($f) => $row[$f] ?? '';
  $trim = fn ($x, $d) => ($x === '' || $x === null) ? '' : rtrim(rtrim(number_format((float) $x, $d, '.', ''), '0'), '.');
@endphp
<tr class="dr-ext-row">
  <td class="text-center fw-bold text-muted row-num pt-3"></td>
  <td>
    <input class="form-control {{ $e('mineral_name') ? 'is-invalid' : '' }}" data-f="mineral_name" name="extractions[{{ $i }}][mineral_name]" maxlength="255" placeholder="e.g. Rough Stone" value="{{ $v('mineral_name') }}" autocomplete="off">
    @if($e('mineral_name'))<div class="invalid-feedback d-block">{{ $e('mineral_name') }}</div>@endif
  </td>
  <td>
    <input type="number" step="any" min="0" class="form-control font-monospace {{ $e('volume_cbm') ? 'is-invalid' : '' }}" data-f="volume_cbm" name="extractions[{{ $i }}][volume_cbm]" placeholder="0" value="{{ $trim($v('volume_cbm'), 3) }}">
    @if($e('volume_cbm'))<div class="invalid-feedback d-block">{{ $e('volume_cbm') }}</div>@endif
  </td>
  <td>
    <input type="number" step="any" min="0" class="form-control font-monospace {{ $e('bulk_density') ? 'is-invalid' : '' }}" data-f="bulk_density" name="extractions[{{ $i }}][bulk_density]" placeholder="e.g. 2.6" value="{{ $trim($v('bulk_density'), 4) }}">
    @if($e('bulk_density'))<div class="invalid-feedback d-block">{{ $e('bulk_density') }}</div>@endif
  </td>
  <td>
    <input type="text" class="form-control font-monospace dr-ext-mt" readonly tabindex="-1" aria-label="Extracted volume in MT (calculated)" placeholder="auto" value="{{ $trim($v('volume_mt'), 3) }}">
  </td>
  <td class="pt-2"><button type="button" class="btn dr-ext-remove" title="Remove this row"><i class="bi bi-trash3-fill"></i></button></td>
</tr>
