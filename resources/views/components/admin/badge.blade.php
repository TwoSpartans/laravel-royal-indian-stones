@props(['tone' => null])
<span {{ $attributes->class(['ap-badge', 'is-'.$tone => $tone !== null]) }}>{{ $slot }}</span>
