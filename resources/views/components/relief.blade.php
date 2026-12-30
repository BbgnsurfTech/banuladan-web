@php($id = 'relief-'.Str::random(6))
<svg class="relief" aria-hidden="true"><defs><pattern id="{{ $id }}" width="46" height="46" patternUnits="userSpaceOnUse"><path d="M3 43L23 8 43 43M13 43l10-17 10 17" fill="none" stroke="#fff" stroke-width="3"/></pattern></defs><rect width="100%" height="46" fill="url(#{{ $id }})"/></svg>
