@php
  $key = $section.'.'.$slot;
  $photoId = 'photo-'.$section.'-'.$slot;
@endphp
<div class="home-photo ap-form">
  <div class="ap-photo-frame">
    <img src="{{ $source }}" alt="{{ $alt }}" data-photo-preview @if($source === '') hidden @endif>
    <p data-photo-missing @if($source !== '') hidden @endif>No photo yet</p>
  </div>
  <p class="ap-help" data-photo-caption>{{ $state }}</p>
  <div class="ap-field">
    <label class="ap-label" for="{{ $photoId }}">Replace the photo</label>
    <input class="ap-input" id="{{ $photoId }}" name="photo[{{ $section }}][{{ $slot }}]" type="file" accept="image/jpeg,image/png,image/webp" data-field="photo" aria-describedby="{{ $photoId }}-help {{ $photoId }}-error" @if($errors->has('photo.'.$key)) aria-invalid="true" @endif>
    <p class="ap-help" id="{{ $photoId }}-help">JPG, PNG or WebP, up to 5 MB. {{ $note }}</p>
    <p class="ap-error" id="{{ $photoId }}-error" data-file-error @unless($errors->has('photo.'.$key)) hidden @endunless>@error('photo.'.$key){{ $message }}@enderror</p>
  </div>
  <div class="ap-actions"><button class="ap-btn is-small" type="button" data-clear-photo hidden>Remove the chosen photo</button></div>
  @if($custom)
    <label class="ap-check"><input type="checkbox" name="restore[{{ $section }}][{{ $slot }}]" value="1" data-field="restore" @checked($restoring)> Use the original photo</label>
  @endif
</div>
