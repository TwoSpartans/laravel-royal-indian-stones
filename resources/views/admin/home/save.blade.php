<div class="ap-save">
  <p class="ap-save-note {{ $errors->any() ? 'is-error' : 'is-saved' }}" data-save-state role="status">
    <i class="bi {{ $errors->any() ? 'bi-exclamation-circle' : 'bi-check-circle' }}" data-save-icon aria-hidden="true"></i>
    <span data-save-label>{{ $errors->any() ? 'Check the highlighted fields' : 'All changes saved' }}</span>
  </p>
  <button class="ap-btn" type="button" data-discard disabled>Discard changes</button>
  <button class="ap-btn ap-btn-primary" type="submit" data-save>{{ $label }}</button>
</div>
