@props(['at', 'clock' => false])
@if($at)<time datetime="{{ $at->toIso8601String() }}">{{ $at->timezone('Asia/Kolkata')->format($clock ? 'j M Y, g:i a' : 'j M Y') }}</time>@endif
