<form method="post" action="{{ route('samples.cart.destroy', $line['id']) }}" class="rs-line-remove" data-rs-line-form>
  @csrf
  @method('DELETE')
  <button type="submit" class="rs-icon-button" aria-label="Remove {{ $name }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
</form>
