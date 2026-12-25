@props(['src', 'alt' => '', 'sizes' => '96px', 'loading' => 'lazy'])
<span {{ $attributes->class(['rs-image']) }}>
  @if($src)
    <x-picture :src="$src" :alt="$alt" :sizes="$sizes" :loading="$loading" />
  @else
    <span class="rs-image-empty"><i class="bi bi-image" aria-hidden="true"></i><span class="visually-hidden">No photo yet</span></span>
  @endif
</span>
