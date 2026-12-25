@props(['key', 'sort', 'newestFirst' => false])
@php
  $ascending = $sort === $key;
  $descending = $sort === '-'.$key;
  $next = $ascending || (! $descending && $newestFirst) ? '-'.$key : $key;
@endphp
<th scope="col" @if($ascending || $descending) aria-sort="{{ $ascending ? 'ascending' : 'descending' }}" @endif {{ $attributes }}>
  <a class="ap-sort" href="{{ request()->fullUrlWithQuery(['sort' => $next, 'page' => null]) }}">
    {{ $slot }}
    <i class="bi bi-{{ $ascending ? 'arrow-up' : ($descending ? 'arrow-down' : 'arrow-down-up') }}" aria-hidden="true"></i>
  </a>
</th>
