@props(['posts'])

<div class="journal-edit journal-edit--{{ $posts->count() }}">
  @foreach($posts as $post)
    @php
        $layout = match (true) {
            $posts->count() === 1 => 'full',
            $posts->count() === 2 => 'half',
            $loop->first => 'lead',
            default => 'row',
        };
    @endphp
    <x-journal.card :post="$post" :layout="$layout" />
  @endforeach
</div>
