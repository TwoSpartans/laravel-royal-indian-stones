@props(['action', 'id', 'name', 'first' => false, 'last' => false])
<div class="ap-move">
  @foreach(['up' => $first, 'down' => $last] as $direction => $blocked)
    <form method="post" action="{{ $action }}">
      @csrf
      <input type="hidden" name="id" value="{{ $id }}">
      <input type="hidden" name="direction" value="{{ $direction }}">
      <button class="ap-icon-btn" type="submit" @disabled($blocked) aria-label="Move {{ $name }} {{ $direction }}" title="Move {{ $direction }}"><i class="bi bi-arrow-{{ $direction }}" aria-hidden="true"></i></button>
    </form>
  @endforeach
</div>
