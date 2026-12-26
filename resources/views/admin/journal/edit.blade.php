@php
    $partFields = [
        'cover' => ['eyebrow', 'heading_lead', 'heading_emphasis', 'introduction', 'cover_button', 'caption', 'cover_image_alt', 'cover', 'remove_cover'],
        'edit' => ['edit_kicker', 'edit_heading', 'edit_posts', 'edit_posts.*'],
        'shop' => ['shop_enabled', 'shop_kicker', 'shop_heading', 'shop_button', 'shop_products', 'shop_products.*'],
        'people' => ['maker_enabled', 'maker_eyebrow', 'maker_heading', 'maker_body', 'maker_label', 'maker_link', 'maker_path', 'maker_story', 'maker_image_alt', 'maker_photo', 'remove_maker_photo'],
        'closer' => ['closer_enabled', 'closer_kicker', 'closer_heading', 'closer_category_id'],
        'list' => ['list_heading'],
    ];
    $opens = fn (string $part): bool => $errors->hasAny($partFields[$part]) || ($part === 'cover' && ! $errors->any());
    $isOn = fn (string $field): bool => session()->hasOldInput() ? (bool) old($field) : $settings->{$field};
    $link = old('maker_link', $settings->maker_post_id ? 'story' : 'page');
    $photos = [
        'cover' => ['own' => filled($settings->cover_image), 'standard' => \App\Models\JournalSetting::COVER_IMAGE, 'current' => $settings->cover_image],
        'maker_photo' => ['own' => filled($settings->maker_image), 'standard' => \App\Models\JournalSetting::PEOPLE_IMAGE, 'current' => $settings->maker_image],
    ];
@endphp
<x-admin.layout title="Blog page" description="Change the texts, photos, stories and stones on the blog page. Visitors see your changes when you save.">
  @push('head')
    <link href="{{ asset('assets/css/admin-editors.css') }}?v=2" rel="stylesheet">
  @endpush
  <x-slot:actions>
    <a class="ap-btn" href="{{ route('admin.posts.index') }}">Articles</a>
    <a class="ap-btn" href="{{ url('/blog') }}" target="_blank" rel="noopener">View the blog <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
  </x-slot:actions>

  @unless($hasStories)
    <x-admin.alert tone="info">No story is published yet. Visitors see the cover and a message that stories are on the way.</x-admin.alert>
  @endunless

  <div class="journal-editor" data-journal-editor data-view="edit">
    <div class="ap-tabs journal-editor-tabs" role="tablist" aria-label="Edit or preview">
      <button type="button" role="tab" id="journal-tab-edit" aria-controls="journal-edit" aria-selected="true" data-view-tab="edit"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</button>
      <button type="button" role="tab" id="journal-tab-preview" aria-controls="journal-preview" aria-selected="false" tabindex="-1" data-view-tab="preview"><i class="bi bi-eye" aria-hidden="true"></i> Preview</button>
    </div>

    <form id="journal-edit" class="journal-editor-form" method="post" action="{{ route('admin.journal.update') }}" enctype="multipart/form-data" novalidate data-journal-form>
      @csrf
      @method('PUT')
      <p class="ap-help">The grey text in a field is the standard wording. It is used when you leave the field empty. Lines marked optional stay empty.</p>

      <x-admin.page-part part="cover" number="1" title="Cover" :open="$opens('cover')">
        <x-admin.input label="Small label" name="eyebrow" :value="$settings->eyebrow" :placeholder="$standard['eyebrow']" />
        <x-admin.input label="Heading" name="heading_lead" :value="$settings->heading_lead" :placeholder="$standard['heading_lead']" />
        <x-admin.input label="Second line of the heading, in italics (optional)" name="heading_emphasis" :value="$settings->heading_emphasis" />
        <x-admin.input label="Text" name="introduction" rows="4" :value="$settings->introduction" :placeholder="$standard['introduction']" />
        <x-admin.input label="Button" name="cover_button" :value="$settings->cover_button" :placeholder="$standard['cover_button']" help="It scrolls down to the stories." />
        <x-admin.photo-field label="Photo" name="cover" :current="$photos['cover']['current'] ?: $photos['cover']['standard']" help="JPG, PNG or WebP, up to 5 MB. A wide photo works best (3:2)." />
        <div data-photo-remove="cover" data-standard="{{ asset($photos['cover']['standard']) }}" @if(! $photos['cover']['own']) hidden @endif>
          <x-admin.check label="Go back to the standard photo" name="remove_cover" />
        </div>
        <x-admin.input label="Photo description" name="cover_image_alt" :value="$settings->cover_image_alt" :placeholder="$standard['cover_image_alt']" help="For people who cannot see the photo. Needed when you use your own photo." />
        <x-admin.input label="Caption under the photo (optional)" name="caption" :value="$settings->caption" />
      </x-admin.page-part>

      <x-admin.page-part part="browse" number="2" title="Topic buttons and search">
        <p>The buttons show every topic that is switched on and has a published story.</p>
        <p><a class="ap-btn" href="{{ route('admin.post-categories.index') }}">Manage topics</a></p>
      </x-admin.page-part>

      <x-admin.page-part part="edit" number="3" title="The Edit" :open="$opens('edit')" text="Three featured stories. The first one is shown large. The home page shows the same three.">
        <x-admin.input label="Small label" name="edit_kicker" :value="$settings->edit_kicker" :placeholder="$standard['edit_kicker']" />
        <x-admin.input label="Heading" name="edit_heading" :value="$settings->edit_heading" :placeholder="$standard['edit_heading']" />
        <x-admin.picker label="Stories" name="edit_posts" :items="$editPosts" :limit="\App\Services\JournalLanding::EDIT_SIZE" :source="route('admin.journal.stories')" choose="Choose a story" empty="No story chosen. The newest stories are shown." />
      </x-admin.page-part>

      <x-admin.page-part part="shop" number="4" title="Shop row" switch="shop_enabled" :on="$isOn('shop_enabled')" :open="$opens('shop')" text="Stones from the catalogue. The same row is shown under every story.">
        <input type="hidden" name="shop_enabled" value="0">
        <x-admin.check label="Show this part" name="shop_enabled" :checked="$settings->shop_enabled" />
        <x-admin.input label="Small label" name="shop_kicker" :value="$settings->shop_kicker" :placeholder="$standard['shop_kicker']" />
        <x-admin.input label="Heading" name="shop_heading" :value="$settings->shop_heading" :placeholder="$standard['shop_heading']" />
        <x-admin.input label="Button" name="shop_button" :value="$settings->shop_button" :placeholder="$standard['shop_button']" />
        <x-admin.picker label="Stones" name="shop_products" :items="$shopProducts" :limit="\App\Services\JournalLanding::SHOP_LIMIT" :source="route('admin.journal.products')" choose="Choose a stone" empty="No stone chosen. The newest four are shown." />
      </x-admin.page-part>

      <x-admin.page-part part="people" number="5" title="People panel" switch="maker_enabled" :on="$isOn('maker_enabled')" :open="$opens('people')" text="A photo and a short text about the people behind the stone.">
        <input type="hidden" name="maker_enabled" value="0">
        <x-admin.check label="Show this part" name="maker_enabled" :checked="$settings->maker_enabled" />
        <fieldset class="ap-fieldset">
          <legend class="ap-label">The button opens</legend>
          <label class="ap-check"><input type="radio" name="maker_link" value="page" @checked($link !== 'story')> A page on this website</label>
          <label class="ap-check"><input type="radio" name="maker_link" value="story" @checked($link === 'story')> A story</label>
        </fieldset>
        <div data-link-choice="page" @if($link === 'story') hidden @endif>
          <x-admin.input label="Page address" name="maker_path" :value="$settings->maker_path" placeholder="/aboutus" list="journal-pages" help="The part after the website name, for example /contact." />
          <datalist id="journal-pages"><option value="/aboutus">About us</option><option value="/contact">Contact us</option><option value="/products">Our stones</option><option value="/samples">Samples</option></datalist>
        </div>
        <div data-link-choice="story" @if($link !== 'story') hidden @endif>
          <x-admin.picker label="Story" name="maker_story" :items="$makerStory" :multiple="false" :ordered="false" :source="route('admin.journal.stories')" choose="Choose a story" empty="No story chosen. Its title, summary and photo are used where you leave a field empty." />
        </div>
        <x-admin.input label="Small label" name="maker_eyebrow" :value="$settings->maker_eyebrow" :placeholder="$standard['maker_eyebrow']" />
        <x-admin.input label="Heading" name="maker_heading" :value="$settings->maker_heading" :placeholder="$standard['maker_heading']" />
        <x-admin.input label="Text" name="maker_body" rows="4" :value="$settings->maker_body" :placeholder="$standard['maker_body']" />
        <x-admin.input label="Button" name="maker_label" :value="$settings->maker_label" :placeholder="$standard['maker_label']" />
        <x-admin.photo-field label="Photo" name="maker_photo" :current="$photos['maker_photo']['current'] ?: $photos['maker_photo']['standard']" help="JPG, PNG or WebP, up to 5 MB." />
        <div data-photo-remove="maker_photo" data-standard="{{ asset($photos['maker_photo']['standard']) }}" @if(! $photos['maker_photo']['own']) hidden @endif>
          <x-admin.check label="Go back to the standard photo" name="remove_maker_photo" />
        </div>
        <x-admin.input label="Photo description" name="maker_image_alt" :value="$settings->maker_image_alt" :placeholder="$standard['maker_image_alt']" help="For people who cannot see the photo. Needed when you use your own photo." />
      </x-admin.page-part>

      <x-admin.page-part part="closer" number="6" title="A Closer Look" switch="closer_enabled" :on="$isOn('closer_enabled')" :open="$opens('closer')" text="The two newest stories from one topic that are not already shown higher on the page.">
        <input type="hidden" name="closer_enabled" value="0">
        <x-admin.check label="Show this part" name="closer_enabled" :checked="$settings->closer_enabled" />
        <x-admin.select label="Topic" name="closer_category_id" :options="['' => 'Choose a topic'] + $closerTopics->all()" :value="$settings->closer_category_id" help="This part stays hidden until you choose a topic." />
        <x-admin.input label="Small label" name="closer_kicker" :value="$settings->closer_kicker" :placeholder="$standard['closer_kicker']" />
        <x-admin.input label="Heading" name="closer_heading" :value="$settings->closer_heading" placeholder="The name of the topic" />
      </x-admin.page-part>

      <x-admin.page-part part="list" number="7" title="All other stories" :open="$opens('list')" text="Every story that is not shown higher on the page, newest first.">
        <x-admin.input label="Heading" name="list_heading" :value="$settings->list_heading" :placeholder="$standard['list_heading']" />
      </x-admin.page-part>

      <x-admin.save-bar label="Save changes" />
    </form>

    <section id="journal-preview" class="journal-editor-preview" aria-label="Preview" data-preview data-preview-url="{{ route('admin.journal.preview') }}">
      <div class="journal-preview-bar">
        <div class="ap-device" role="group" aria-label="Preview size">
          <button type="button" data-device="1440" aria-pressed="true"><i class="bi bi-display" aria-hidden="true"></i> Computer</button>
          <button type="button" data-device="820" aria-pressed="false"><i class="bi bi-tablet" aria-hidden="true"></i> Tablet</button>
          <button type="button" data-device="390" aria-pressed="false"><i class="bi bi-phone" aria-hidden="true"></i> Phone</button>
        </div>
        <p class="ap-help" role="status" data-preview-note>Showing the saved page</p>
      </div>
      <div class="journal-preview-stage" data-preview-stage>
        {{-- Without scripts in the frame, nothing in the preview can be bought, sent or counted. --}}
        <iframe title="Preview of the blog page" src="{{ route('admin.journal.preview') }}" sandbox="allow-same-origin" data-preview-frame></iframe>
      </div>
    </section>
  </div>

  <dialog class="ap-dialog journal-chooser" id="journal-chooser" aria-labelledby="journal-chooser-title">
    <div class="journal-chooser-head">
      <h2 id="journal-chooser-title" data-chooser-title></h2>
      <button type="button" class="ap-icon-btn" data-chooser-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
      <label class="ap-sr" for="journal-chooser-search">Search by name</label>
      <input class="ap-input" id="journal-chooser-search" type="search" placeholder="Search by name" autocomplete="off" maxlength="100" data-chooser-search>
    </div>
    <p class="ap-help" role="status" data-chooser-note></p>
    <ul class="journal-chooser-list" data-chooser-list></ul>
  </dialog>

  @push('scripts')
    <script src="{{ asset('assets/js/journal-editor.js') }}?v=11"></script>
  @endpush
</x-admin.layout>
