@php
    $selectedEdit = array_values((array) old('edit_posts', $journal->edit_post_ids ?? []));
    $selectedCloser = array_values((array) old('closer_posts', $journal->closer_post_ids ?? []));
    $sections = [
        'cover' => 'Cover',
        'featured' => 'Featured story',
    ];
    $errorTabs = [
        'eyebrow' => 'cover',
        'heading_lead' => 'cover',
        'heading_emphasis' => 'cover',
        'introduction' => 'cover',
        'caption' => 'cover',
        'cover_image_alt' => 'cover',
        'cover' => 'cover',
        'remove_cover' => 'cover',
        'edit_kicker' => 'featured',
        'edit_heading' => 'featured',
        'edit_posts' => 'featured',
        'closer_kicker' => 'cover',
        'closer_heading' => 'cover',
        'closer_posts' => 'cover',
        'maker_post_id' => 'cover',
        'maker_eyebrow' => 'cover',
        'maker_heading' => 'cover',
        'maker_body' => 'cover',
        'maker_label' => 'cover',
        'maker_path' => 'cover',
        'maker_image_alt' => 'cover',
        'maker_image' => 'cover',
        'remove_maker_image' => 'cover',
    ];
    $openSection = 'cover';
    foreach ($errors->keys() as $key) {
        $root = explode('.', (string) $key)[0];
        if (isset($errorTabs[$root])) {
            $openSection = $errorTabs[$root];
            break;
        }
    }
    $saved = ! $errors->any() && session('status') === 'Journal page saved.';
    $saveMode = $errors->any() ? 'error' : ($saved ? 'saved' : 'loaded');
    $saveLabel = $saveMode === 'error' ? 'Check the highlighted fields' : 'All changes saved';
    $saveIcon = $saveMode === 'error' ? 'bi-exclamation-circle' : 'bi-check-circle';
    $draftEyebrow = (string) old('eyebrow', $journal->eyebrow);
    $draftLead = (string) old('heading_lead', $journal->heading_lead);
    $draftEmphasis = (string) old('heading_emphasis', $journal->heading_emphasis);
    $draftIntro = (string) old('introduction', $journal->introduction);
    $previewFeature = $preview['featured'];
    $previewStories = $preview['stories'];
    $previewMode = $errors->any()
        ? 'Showing what you typed. It has not been saved.'
        : 'Showing the saved page.';
    $coverFile = is_string($journal->cover_image) && $journal->cover_image !== ''
        ? basename(str_replace('\\', '/', $journal->cover_image))
        : null;
    $featuredValue = (string) ($selectedEdit[0] ?? '');
    $featuredPost = $featuredValue !== '' ? $posts->firstWhere('id', (int) $featuredValue) : null;
@endphp
<x-admin.layout title="Journal page" description="Choose the story at the top of the public journal and the introduction that goes with it. Both tabs are saved together.">
  @push('head')
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,560&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/admin-editors.css') }}?v=1" rel="stylesheet">
    <script>
    document.documentElement.classList.add('journal-editor-enhanced');
    @if(! $errors->any())
    (function () {
      var sections = { cover: 'cover', overview: 'cover', closer: 'cover', maker: 'cover', featured: 'featured', edit: 'featured' };
      var section = sections[location.hash.slice(1)];
      if (section) document.documentElement.dataset.journalSection = section;
    })();
    @endif
    </script>
  @endpush

  <x-slot:actions>
    <button class="ap-btn" type="button" data-preview-open><i class="bi bi-eye" aria-hidden="true"></i> Preview</button>
    <a class="ap-btn" href="{{ url('/blog') }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View public journal</a>
  </x-slot:actions>

  <div data-journal-studio data-open-section="{{ $openSection }}" data-lock="{{ $errors->any() ? '1' : '0' }}" data-save-mode="{{ $saveMode }}">
    @if($errors->any())
      <div class="ap-alert is-bad" role="alert" tabindex="-1" data-journal-errors>
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <div>
          <strong>Check the highlighted fields.</strong>
          <ul>
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif

    <form id="journal-settings" method="post" enctype="multipart/form-data" action="{{ route('admin.journal.update') }}">
      @csrf
      @method('PUT')
      <div class="ap-card journal-main">
        <div class="ap-tabs" role="tablist" aria-label="Journal page sections" data-section-nav>
          @foreach($sections as $key => $label)
            <button type="button" role="tab" id="journal-tab-{{ $key }}" data-section-tab="{{ $key }}" aria-controls="journal-panel-{{ $key }}" aria-selected="{{ $openSection === $key ? 'true' : 'false' }}" tabindex="{{ $openSection === $key ? '0' : '-1' }}">{{ $label }}</button>
          @endforeach
        </div>

        <section id="journal-panel-cover" class="journal-panel{{ $openSection === 'cover' ? ' is-open' : '' }}" data-journal-panel="cover" role="tabpanel" aria-labelledby="journal-tab-cover">
          <p class="ap-card-note">Visitors do not see this introduction at the moment. The public journal opens with the featured story and the list of articles. The words are kept here and appear in the preview.</p>
          <div class="ap-card-body journal-cover">
            <div class="ap-form">
              <h2>Introduction</h2>
              <x-admin.input label="Small line above the heading" name="eyebrow" id="eyebrow" :value="$journal->eyebrow" maxlength="80" required />
              <div class="ap-form-row">
                <x-admin.input label="Heading" name="heading_lead" id="heading_lead" :value="$journal->heading_lead" maxlength="80" required />
                <x-admin.input label="Heading, in italics" name="heading_emphasis" id="heading_emphasis" :value="$journal->heading_emphasis" maxlength="80" required />
              </div>
              <x-admin.input label="Introduction" name="introduction" id="introduction" :value="$journal->introduction" rows="5" maxlength="500" required />
            </div>
            <div class="ap-form">
              <div>
                <h2>Share image</h2>
                <p class="ap-help">Shown when the page is shared and the featured story has no photo.</p>
              </div>
              <div class="ap-photo">
                <div class="ap-photo-frame">
                  @if($journal->cover_image || $preview['standard_cover'])
                    <img src="{{ $journal->cover_image ? asset($journal->cover_image) : $preview['standard_cover'] }}" alt="">
                  @else
                    <span>No photo yet</span>
                  @endif
                </div>
                <div class="ap-form">
                  <p>{{ $journal->cover_image ? 'Your photo: '.$coverFile : 'The standard cover photo.' }}</p>
                  @if($journal->cover_image)
                    <label class="ap-check" for="remove_cover"><input id="remove_cover" type="checkbox" name="remove_cover" value="1" @checked(old('remove_cover'))> Use the standard cover photo</label>
                  @endif
                </div>
              </div>
              <div class="ap-field">
                <label class="ap-label" for="cover">Replace the share image</label>
                <div class="ap-drop" data-cover-drop>
                  <i class="bi bi-image" aria-hidden="true"></i>
                  <p>Drop a photo here, or choose one.</p>
                  <input class="ap-input" id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="cover-help" @if($errors->has('cover')) aria-invalid="true" @endif>
                </div>
                <p class="ap-help" id="cover-help">JPG, PNG or WebP, up to 5 MB.</p>
                @error('cover')<p class="ap-error" id="cover-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</p>@enderror
                <p class="ap-error" id="cover-client-error" role="alert" data-cover-file-error hidden></p>
              </div>
              <div class="ap-photo" data-cover-selected hidden>
                <div class="ap-photo-frame"><img data-cover-selected-image alt=""></div>
                <div class="ap-form">
                  <p><strong data-cover-selected-name></strong><br>This photo is used after you save.</p>
                  <div class="ap-actions"><button class="ap-btn is-small" type="button" data-cover-cancel>Remove the chosen photo</button></div>
                </div>
              </div>
              <x-admin.input label="Photo description" name="cover_image_alt" id="cover_image_alt" :value="$journal->cover_image_alt" maxlength="180" help="Read aloud to visitors who cannot see the photo." />
              <x-admin.input label="Photo caption" name="caption" id="caption" :value="$journal->caption" maxlength="180" help="Kept with the page. Visitors do not see it at the moment." />
            </div>
          </div>
        </section>

        <section id="journal-panel-featured" class="journal-panel{{ $openSection === 'featured' ? ' is-open' : '' }}" data-journal-panel="featured" role="tabpanel" aria-labelledby="journal-tab-featured">
          <div class="ap-card-body ap-form">
            <div>
              <h2>Featured story</h2>
              <p class="ap-help">The large story at the top of the public journal. Leave it blank to feature the latest published story that has a photo. A hidden article is skipped.</p>
            </div>
            <p data-featured-resolved>
              @if(is_array($previewFeature))
                The public journal features “{{ $previewFeature['title'] }}”.
              @else
                No published story is available to feature.
              @endif
            </p>
            <div class="journal-slot" data-featured-slot data-edit-slot="0">
              <div class="journal-slot-face" data-slot-face>
                @if(! $featuredPost)
                  <div>
                    <p class="journal-slot-title">Latest published story</p>
                    <p class="ap-help">No story is chosen, so the latest one with a photo is used.</p>
                  </div>
                  <button class="ap-btn" type="button" data-slot-choose>Choose a story</button>
                @else
                  <div>
                    <p class="journal-slot-title">{{ $featuredPost->title }}</p>
                    <p class="ap-help">{{ $featuredPost->is_published ? 'Featured on the public journal.' : 'Hidden. The public page skips it.' }}</p>
                  </div>
                  <div class="ap-actions">
                    <button class="ap-btn" type="button" data-slot-choose>Change</button>
                    <button class="ap-btn" type="button" data-slot-clear>Use latest story</button>
                  </div>
                @endif
              </div>
              <div class="ap-field journal-slot-select">
                <label class="ap-label" for="edit-post-0">Featured story</label>
                <select class="ap-select" id="edit-post-0" name="edit_posts[]" @if($errors->has('edit_posts.0')) aria-invalid="true" aria-describedby="edit-post-0-error" @endif>
                  <option value="">Not chosen</option>
                  @foreach($posts as $post)
                    <option value="{{ $post->id }}" @selected($featuredValue === (string) $post->id)>{{ $post->title }}{{ $post->is_published ? '' : ' (hidden)' }}</option>
                  @endforeach
                </select>
              </div>
              @error('edit_posts.0')<p class="ap-error" id="edit-post-0-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</p>@enderror
            </div>
           <div hidden>
             <input id="edit_kicker" name="edit_kicker" value="{{ old('edit_kicker', $journal->edit_kicker) }}">
             <input id="edit_heading" name="edit_heading" value="{{ old('edit_heading', $journal->edit_heading) }}">
             @for($slot = 1; $slot < 3; $slot++)
               @php $slotValue = (string) ($selectedEdit[$slot] ?? ''); @endphp
               <select id="edit-post-{{ $slot }}" name="edit_posts[]" data-preserved-edit>
                 <option value="">Not chosen</option>
                 @foreach($posts as $post)
                   <option value="{{ $post->id }}" @selected($slotValue === (string) $post->id)>{{ $post->title }}{{ $post->is_published ? '' : ' (hidden)' }}</option>
                 @endforeach
               </select>
             @endfor
             <input id="closer_kicker" name="closer_kicker" value="{{ old('closer_kicker', $journal->closer_kicker) }}">
             <input id="closer_heading" name="closer_heading" value="{{ old('closer_heading', $journal->closer_heading) }}">
             @for($slot = 0; $slot < 2; $slot++)
               @php $closerValue = (string) ($selectedCloser[$slot] ?? ''); @endphp
               <select id="closer-post-{{ $slot }}" name="closer_posts[]" data-preserved-edit>
                 <option value="">Not chosen</option>
                 @foreach($posts as $post)
                   <option value="{{ $post->id }}" @selected($closerValue === (string) $post->id)>{{ $post->title }}{{ $post->is_published ? '' : ' (hidden)' }}</option>
                 @endforeach
               </select>
             @endfor
             <select id="maker_post_id" name="maker_post_id">
               <option value="">None</option>
               @foreach($posts as $post)
                 <option value="{{ $post->id }}" @selected((string) old('maker_post_id', $journal->maker_post_id) === (string) $post->id)>{{ $post->title }}{{ $post->is_published ? '' : ' (hidden)' }}</option>
               @endforeach
             </select>
             <input id="maker_path" name="maker_path" value="{{ old('maker_path', $journal->maker_path) }}" @if($errors->has('maker_path')) aria-invalid="true" @endif>
             <input id="maker_eyebrow" name="maker_eyebrow" value="{{ old('maker_eyebrow', $journal->maker_eyebrow) }}">
             <input id="maker_heading" name="maker_heading" value="{{ old('maker_heading', $journal->maker_heading) }}">
             <textarea id="maker_body" name="maker_body">{{ old('maker_body', $journal->maker_body) }}</textarea>
             <input id="maker_label" name="maker_label" value="{{ old('maker_label', $journal->maker_label) }}">
             <input id="maker_image_alt" name="maker_image_alt" value="{{ old('maker_image_alt', $journal->maker_image_alt) }}">
             <input id="maker_image" name="maker_image" type="file" accept="image/jpeg,image/png,image/webp">
             @if(old('remove_maker_image'))
               <input type="checkbox" name="remove_maker_image" value="1" checked>
             @endif
           </div>
          </div>
        </section>
      </div>

      <div class="ap-save">
        <p class="ap-save-note is-{{ $saveMode }}" data-save-state role="status">
          <i class="bi {{ $saveIcon }}" data-save-icon aria-hidden="true"></i>
          <span data-save-label>{{ $saveLabel }}</span>
        </p>
        <button class="ap-btn" type="button" data-discard disabled>Discard changes</button>
        <button class="ap-btn ap-btn-primary" type="submit">Save journal page</button>
      </div>
    </form>

    <dialog class="ap-dialog is-wide" data-preview-dialog aria-labelledby="journal-preview-title">
      <div class="ap-dialog-bar">
        <h2 id="journal-preview-title">Journal preview</h2>
        <div class="ap-actions">
          <x-admin.device-switch desktop='data-cover-device="desktop"' mobile='data-cover-device="mobile"' />
          <button class="ap-icon-btn" type="button" data-preview-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </div>
      </div>
      <div class="ap-dialog-scroll journal-preview-body">
        <p class="ap-help"><span data-preview-mode>{{ $previewMode }}</span> This is close to the public page, not an exact copy. It shows up to {{ $preview['story_limit'] }} of the latest stories, and the public page lists {{ $preview['page_size'] }}.</p>
        <div class="journal-preview-paper" data-preview-paper>
          <div class="journal-preview-intro">
            <div>
              <p class="journal-preview-eyebrow" data-preview-eyebrow>{{ $draftEyebrow }}</p>
              <p class="journal-preview-heading">
                <span data-preview-lead>{{ $draftLead }}</span>
                <em data-preview-emphasis>{{ $draftEmphasis }}</em>
              </p>
            </div>
            <p class="journal-preview-lede" data-preview-intro>{{ $draftIntro }}</p>
          </div>
          @if($preview['empty'])
            <div class="journal-preview-empty" data-preview-empty>
              <h3>Stories are on the way.</h3>
              <p>There are no published stories yet. The workshop and the stone collection are open while the journal grows.</p>
            </div>
          @else
            <article class="journal-preview-feature" data-preview-feature>
              @if(is_array($previewFeature))
                <a class="journal-preview-feature-link" href="{{ $previewFeature['url'] }}" target="_blank" rel="noopener noreferrer">
                  <div class="journal-preview-feature-media">
                    @if($previewFeature['image'])
                      <img src="{{ $previewFeature['image'] }}" alt="{{ $previewFeature['alt'] }}">
                    @else
                      <p class="journal-preview-nophoto">No photograph on this story.</p>
                    @endif
                  </div>
                  <div class="journal-preview-feature-copy">
                    <p class="journal-preview-kicker">Featured story
                      @if($previewFeature['category'])
                        <span aria-hidden="true"> / </span>{{ $previewFeature['category'] }}
                      @endif
                    </p>
                    <h3 class="journal-preview-feature-title">{{ $previewFeature['title'] }}</h3>
                    @if($previewFeature['summary'] !== '')
                      <p class="journal-preview-summary">{{ $previewFeature['summary'] }}</p>
                    @endif
                    <p class="journal-preview-meta">{{ $previewFeature['minutes'] }} min read</p>
                    <span class="journal-preview-button">Read the story</span>
                  </div>
                </a>
              @endif
            </article>
            <section class="journal-preview-latest" aria-labelledby="journal-preview-latest-title">
              <h3 id="journal-preview-latest-title" class="journal-preview-latest-heading">Latest stories</h3>
              <div class="journal-preview-stories" data-preview-stories>
                @foreach($previewStories as $story)
                  <article class="journal-preview-story">
                    <a href="{{ $story['url'] }}" target="_blank" rel="noopener noreferrer">
                      <div class="journal-preview-story-media">
                        @if($story['image'])
                          <img src="{{ $story['image'] }}" alt="{{ $story['decorative'] ? '' : $story['alt'] }}">
                        @else
                          <p class="journal-preview-nophoto">No photograph</p>
                        @endif
                      </div>
                      <h4 class="journal-preview-story-title">{{ $story['title'] }}</h4>
                      @if($story['summary'] !== '')
                        <p class="journal-preview-summary">{{ $story['summary'] }}</p>
                      @endif
                      <p class="journal-preview-meta">{{ $story['minutes'] }} min read</p>
                    </a>
                  </article>
                @endforeach
              </div>
              <p class="journal-preview-none" data-preview-none @if($previewStories !== []) hidden @endif>No further published stories.</p>
              <p class="journal-preview-more" data-preview-more @if($preview['more'] < 1) hidden @endif>@if($preview['more'] === 1)1 more published story is on the public page.@elseif($preview['more'] > 1){{ $preview['more'] }} more published stories are on the public page.@endif</p>
            </section>
          @endif
        </div>
      </div>
    </dialog>

    <dialog class="ap-dialog is-wide" data-article-picker aria-labelledby="journal-picker-title" aria-describedby="journal-picker-context">
      <div class="ap-dialog-bar">
        <div>
          <h2 id="journal-picker-title">Select a published story</h2>
          <p class="ap-help" id="journal-picker-context" data-picker-context>Hidden articles are not listed.</p>
        </div>
        <button class="ap-icon-btn" type="button" data-picker-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
      </div>
      <div class="ap-filters">
        <div class="ap-field is-wide">
          <label class="ap-label" for="journal-picker-search">Search by title</label>
          <input class="ap-input" id="journal-picker-search" type="search" data-picker-search>
        </div>
        <div class="ap-field">
          <label class="ap-label" for="journal-picker-sort">Sort by</label>
          <select class="ap-select" id="journal-picker-sort" data-picker-sort>
            <option value="newest">Newest</option>
            <option value="title">Title</option>
          </select>
        </div>
      </div>
      <div class="ap-dialog-scroll journal-picker-scroll">
        <div class="ap-gallery" data-picker-list role="group" aria-label="Published stories"></div>
        <p data-picker-empty hidden>No published story matches that title.</p>
      </div>
      <div class="ap-dialog-foot">
        <button class="ap-btn" type="button" data-picker-clear>Use latest story</button>
        <button class="ap-btn ap-btn-primary" type="button" data-picker-use disabled>Use selected story</button>
      </div>
    </dialog>
  </div>
  <script type="application/json" id="journal-preview-data">{!! json_encode(['cards' => $preview['cards'], 'order' => $preview['order'], 'fallbackId' => $preview['fallback_id'], 'storyLimit' => $preview['story_limit']], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>

  @push('scripts')
    <script src="{{ asset('assets/js/journal-editor.js') }}?v=10"></script>
  @endpush
</x-admin.layout>
