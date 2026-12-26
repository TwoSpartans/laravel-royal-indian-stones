@props(['id', 'title', 'kicker' => ''])

<div class="journal-heading">
  <div>
    @if($kicker !== '')
      <p class="eyebrow">{{ $kicker }}</p>
    @endif
    <h2 id="{{ $id }}">{{ $title }}</h2>
  </div>
  {{ $slot }}
</div>
