@props(['enquiry', 'route'])
@if($enquiry->attachments->isNotEmpty())
  <div class="ap-card-body ap-files">
    <h3>Attached files</h3>
    <ul>
      @foreach($enquiry->attachments as $attachment)
        <li><a href="{{ route($route, [$enquiry, $attachment]) }}" download><i class="bi bi-paperclip" aria-hidden="true"></i>{{ $attachment->original_name }}</a> <span class="ap-help">{{ \Illuminate\Support\Number::fileSize($attachment->size) }}</span></li>
      @endforeach
    </ul>
  </div>
@endif
