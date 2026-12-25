@props(['label'])
@if(trim((string) $slot) !== '')
<div><dt>{{ $label }}</dt><dd>{{ $slot }}</dd></div>
@endif
