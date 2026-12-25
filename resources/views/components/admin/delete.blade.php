@props(['action', 'label', 'title', 'text' => 'This cannot be undone.', 'confirm' => 'Delete'])
<form method="post" action="{{ $action }}" data-confirm="{{ $title }}" data-confirm-text="{{ $text }}" data-confirm-action="{{ $confirm }}">
  @csrf
  @method('DELETE')
  <button class="ap-icon-btn is-danger" type="submit" aria-label="{{ $label }}" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i></button>
</form>
