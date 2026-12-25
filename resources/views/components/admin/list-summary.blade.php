@props(['total', 'one', 'many', 'selectable' => true])
<div class="ap-list-summary">
  <p>{{ $total }} {{ $total === 1 ? $one : $many }}</p>
  @if($selectable && $total > 0)
    <label class="ap-check ap-only-mobile"><input type="checkbox" data-bulk-all> Select all on this page</label>
  @endif
</div>
