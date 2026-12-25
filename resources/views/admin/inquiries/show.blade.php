@php $reference = $enquiry->reference ?: 'Inquiry '.$enquiry->id; @endphp
<x-admin.layout :title="$reference" :description="'From '.$enquiry->name.($enquiry->company_name ? ', '.$enquiry->company_name : '').'.'" :breadcrumbs="['Bulk inquiries' => route('admin.inquiries.index')]">
  <div class="ap-columns">
    <div class="ap-stack">
      <section class="ap-card" aria-labelledby="request-title">
        <div class="ap-card-head"><h2 id="request-title">What the buyer needs</h2></div>
        <div class="ap-card-body"><p class="ap-prose">{{ $enquiry->project_requirements ?: $enquiry->message }}</p></div>
        <dl class="ap-facts is-wide">
          <x-admin.fact label="Product">{{ $enquiry->product }}</x-admin.fact>
          <x-admin.fact label="Form">{{ $enquiry->product_form }}</x-admin.fact>
          <x-admin.fact label="Finish">{{ $enquiry->finish }}</x-admin.fact>
          <x-admin.fact label="Dimensions">{{ $enquiry->dimensions }}</x-admin.fact>
          <x-admin.fact label="Thickness">{{ $enquiry->thickness }}</x-admin.fact>
          <x-admin.fact label="Size grade">{{ $enquiry->size_grade }}</x-admin.fact>
          <x-admin.fact label="Quantity">{{ trim($enquiry->quantity.' '.$enquiry->quantity_unit) }}</x-admin.fact>
          <x-admin.fact label="Destination">{{ $enquiry->destination }}</x-admin.fact>
          <x-admin.fact label="Port or delivery">{{ $enquiry->destination_port }}</x-admin.fact>
        </dl>
        @if($enquiry->attachments->isNotEmpty())
          <div class="ap-card-body ap-files">
            <h3>Attached files</h3>
            <ul>
              @foreach($enquiry->attachments as $attachment)
                <li><a href="{{ route('admin.inquiries.attachments.download', [$enquiry, $attachment]) }}" download><i class="bi bi-paperclip" aria-hidden="true"></i>{{ $attachment->original_name }}</a> <span class="ap-help">{{ \Illuminate\Support\Number::fileSize($attachment->size) }}</span></li>
              @endforeach
            </ul>
          </div>
        @endif
      </section>

      <section class="ap-card" id="replies" aria-labelledby="replies-title">
        <div class="ap-card-head"><h2 id="replies-title">Replies to the buyer</h2></div>
        @if($enquiry->replies->isNotEmpty())
          <ol class="ap-thread">
            @foreach($enquiry->replies as $reply)
              <li>
                <p class="ap-thread-meta"><strong>{{ $reply->user?->name ?? 'Former user' }}</strong> <x-admin.time :at="$reply->created_at" clock /> <x-admin.badge :tone="$reply->emailed ? 'good' : 'bad'">{{ $reply->emailed ? 'Emailed' : 'Not emailed' }}</x-admin.badge></p>
                <p class="ap-prose">{{ $reply->body }}</p>
              </li>
            @endforeach
          </ol>
        @endif
        <form class="ap-card-body ap-form" method="post" action="{{ route('admin.inquiries.replies.store', $enquiry) }}" data-unsaved>
          @csrf
          <x-admin.field label="Write a reply" name="body" id="body" :help="'Sent by email to '.$enquiry->email.' as soon as you press the button.'">
            <textarea class="ap-input" id="body" name="body" rows="5" maxlength="8000" required aria-describedby="body-help @error('body') body-error @enderror" @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
          </x-admin.field>
          <div><button class="ap-btn ap-btn-primary" type="submit"><i class="bi bi-send" aria-hidden="true"></i> Send reply</button></div>
        </form>
      </section>

      <section class="ap-card" id="notes" aria-labelledby="notes-title">
        <div class="ap-card-head"><h2 id="notes-title">Internal notes</h2></div>
        @if($enquiry->notes->isNotEmpty())
          <ol class="ap-thread">
            @foreach($enquiry->notes as $note)
              <li>
                <p class="ap-thread-meta"><strong>{{ $note->user?->name ?? 'Former user' }}</strong> <x-admin.time :at="$note->created_at" clock /></p>
                <p class="ap-prose">{{ $note->note }}</p>
              </li>
            @endforeach
          </ol>
        @endif
        <form class="ap-card-body ap-form" method="post" action="{{ route('admin.inquiries.notes.store', $enquiry) }}" data-unsaved>
          @csrf
          <x-admin.field label="Add a note" name="note" id="note" help="Only administrators see notes.">
            <textarea class="ap-input" id="note" name="note" rows="3" maxlength="4000" required aria-describedby="note-help @error('note') note-error @enderror" @error('note') aria-invalid="true" @enderror>{{ old('note') }}</textarea>
          </x-admin.field>
          <div><button class="ap-btn" type="submit">Save note</button></div>
        </form>
      </section>
    </div>

    <div class="ap-stack">
      <section class="ap-card" aria-labelledby="progress-title">
        <div class="ap-card-head"><h2 id="progress-title">Progress</h2><x-admin.enquiry-status :status="$enquiry->status" /></div>
        <form class="ap-card-body ap-form" method="post" action="{{ route('admin.inquiries.update', $enquiry) }}" data-unsaved>
          @csrf
          @method('PUT')
          @foreach([
            'status' => ['Status', \App\Enums\EnquiryStatus::cases()],
            'quotation_status' => ['Quotation', \App\Enums\QuotationStatus::cases()],
            'follow_up_status' => ['Follow-up', \App\Enums\FollowUpStatus::cases()],
          ] as $field => [$label, $choices])
            <x-admin.field :label="$label" :name="$field" :id="$field">
              <select class="ap-select" id="{{ $field }}" name="{{ $field }}" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @foreach($choices as $choice)
                  <option value="{{ $choice->value }}" @selected(old($field, $enquiry->{$field}?->value) === $choice->value)>{{ $choice->label() }}</option>
                @endforeach
              </select>
            </x-admin.field>
          @endforeach
          <x-admin.field label="Assigned to" name="assigned_to" id="assigned_to">
            <select class="ap-select" id="assigned_to" name="assigned_to" @error('assigned_to') aria-invalid="true" aria-describedby="assigned_to-error" @enderror>
              <option value="">Nobody yet</option>
              @foreach($admins as $admin)
                <option value="{{ $admin->id }}" @selected((string) old('assigned_to', $enquiry->assigned_to) === (string) $admin->id)>{{ $admin->name }}</option>
              @endforeach
            </select>
          </x-admin.field>
          <div><button class="ap-btn ap-btn-primary" type="submit">Save progress</button></div>
        </form>
      </section>

      <section class="ap-card" aria-labelledby="buyer-title">
        <div class="ap-card-head"><h2 id="buyer-title">Buyer</h2></div>
        <dl class="ap-facts">
          <x-admin.fact label="Name">{{ $enquiry->name }}</x-admin.fact>
          <x-admin.fact label="Company">{{ $enquiry->company_name }}</x-admin.fact>
          <x-admin.fact label="Email"><a href="mailto:{{ rawurlencode($enquiry->email) }}">{{ $enquiry->email }}</a></x-admin.fact>
          <x-admin.fact label="Phone">@if($enquiry->phone)<a href="tel:{{ preg_replace('/[^+\d]/', '', $enquiry->phone_country_code.$enquiry->phone) }}">{{ trim($enquiry->phone_country_code.' '.$enquiry->phone) }}</a>@endif</x-admin.fact>
          <x-admin.fact label="Received"><x-admin.time :at="$enquiry->created_at" clock /></x-admin.fact>
        </dl>
      </section>

      <form method="post" action="{{ route('admin.inquiries.destroy', $enquiry) }}" data-confirm="Delete {{ $reference }}?" data-confirm-text="The inquiry, its notes, replies and attached files are removed. This cannot be undone." data-confirm-action="Delete inquiry">
        @csrf
        @method('DELETE')
        <button class="ap-btn ap-btn-remove" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> Delete inquiry</button>
      </form>
    </div>
  </div>
</x-admin.layout>
