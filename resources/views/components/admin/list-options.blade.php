@props(['list', 'sorts'])
<x-admin.field class="ap-show-small" label="Sort by" name="sort" id="list-sort">
  <select class="ap-select" id="list-sort" name="sort">
    @foreach($sorts as $value => $name)
      <option value="{{ $value }}" @selected($list->sort === $value)>{{ $name }}</option>
    @endforeach
  </select>
</x-admin.field>
<x-admin.field class="is-narrow" label="Per page" name="per_page" id="list-per-page">
  <select class="ap-select" id="list-per-page" name="per_page">
    @foreach($list::PAGE_SIZES as $size)
      <option value="{{ $size }}" @selected($list->perPage === $size)>{{ $size }}</option>
    @endforeach
  </select>
</x-admin.field>
<button class="ap-btn" type="submit">Apply</button>
