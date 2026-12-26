@props(['id'])
@php
  $types = \App\Models\EnquiryAttachment::EXTENSIONS;
  $maxFiles = \App\Models\EnquiryAttachment::MAX_FILES;
  $maxMegabytes = \App\Models\EnquiryAttachment::MAX_KILOBYTES / 1024;
@endphp
<input id="{{ $id }}" name="attachments[]" type="file" multiple accept=".{{ implode(',.', $types) }}" data-max-files="{{ $maxFiles }}" data-max-megabytes="{{ $maxMegabytes }}" aria-describedby="{{ $id }}_help">
<p class="field-help" id="{{ $id }}_help">Up to {{ $maxFiles }} files, {{ $maxMegabytes }} MB each: JPG, PNG, WebP, PDF, Word or Excel.</p>
