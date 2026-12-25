@props(['lines'])
<address class="ap-address">
  @foreach(array_filter($lines, fn ($line) => trim((string) $line) !== '') as $line)
    <span>{{ $line }}</span>
  @endforeach
</address>
