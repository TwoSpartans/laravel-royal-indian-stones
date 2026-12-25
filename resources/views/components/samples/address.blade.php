@props(['lines'])
<address class="rs-address">@foreach(array_filter($lines, filled(...)) as $row)<span>{{ $row }}</span>@endforeach</address>
