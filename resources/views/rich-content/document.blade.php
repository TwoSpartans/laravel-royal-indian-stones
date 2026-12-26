@php
  $inline = app(\App\Services\RichContent\RichContentRenderer::class);
@endphp
@foreach($blocks as $block)
  @continue(! is_array($block))
  @php
    $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];
    $frame = $frames->classes($attrs['frame'] ?? null);
  @endphp
  @switch($block['type'] ?? '')
    @case('paragraph')
      <p class="{{ $frame }}">{!! $inline->inline($block['content'] ?? []) !!}</p>
      @break
    @case('heading')
      @if((int) ($attrs['level'] ?? 2) === 3)
        <h3 class="{{ $frame }}">{!! $inline->inline($block['content'] ?? []) !!}</h3>
      @else
        <h2 class="{{ $frame }}">{!! $inline->inline($block['content'] ?? []) !!}</h2>
      @endif
      @break
    @case('list')
      @php $listTag = ($attrs['style'] ?? 'bullet') === 'numbered' ? 'ol' : 'ul'; @endphp
      <{{ $listTag }} class="rich-list {{ $frame }}">
        @foreach($block['content'] ?? [] as $line)
          @continue(! is_array($line) || ($line['content'] ?? []) === [])
          <li>{!! $inline->inline($line['content']) !!}</li>
        @endforeach
      </{{ $listTag }}>
      @break
    @case('quote')
      @if(($block['content'] ?? []) !== [])
        <figure class="rich-quote {{ $frame }}">
          <blockquote><p>{!! $inline->inline($block['content']) !!}</p></blockquote>
          @if(filled($attrs['source'] ?? null))<figcaption>{{ $attrs['source'] }}</figcaption>@endif
        </figure>
      @endif
      @break
    @case('video')
      @php $player = \App\Services\RichContent\VideoAddress::player($attrs['url'] ?? null); @endphp
      @if($player)
        <figure class="rich-video {{ $frame }}">
          <div class="rich-video__frame"><iframe src="{{ $player }}" title="{{ ($attrs['title'] ?? '') ?: 'Video' }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
          @if(filled($attrs['caption'] ?? null))<figcaption>{{ $attrs['caption'] }}</figcaption>@endif
        </figure>
      @endif
      @break
    @case('splitSection')
      @php
        $photo = $media->get((int) ($attrs['mediaId'] ?? 0));
        $layout = ($attrs['layout'] ?? 'image-right') === 'image-left' ? 'image-left' : 'image-right';
        $paragraphs = $inline->paragraphs((string) ($attrs['body'] ?? ''));
      @endphp
      <section class="rich-split {{ $frame }} is-{{ $layout }}">
        <div class="rich-split__copy">
          @if(filled($attrs['heading'] ?? null))<h3>{{ $attrs['heading'] }}</h3>@endif
          @foreach($paragraphs as $paragraph)
            <p>{!! nl2br(e($paragraph)) !!}</p>
          @endforeach
        </div>
        <figure class="rich-split__media">
          @if($photo)
            <x-picture src="{{ $photo->path }}" alt="{{ $attrs['decorative'] ?? false ? '' : ($attrs['alt'] ?? $photo->alt) }}" loading="lazy" sizes="(max-width: 991px) calc(100vw - 32px), min(560px, 46vw)" />
            @if(filled($attrs['caption'] ?? null))<figcaption>{{ $attrs['caption'] }}</figcaption>@endif
          @else
            <p>This photograph is unavailable.</p>
          @endif
        </figure>
      </section>
      @break
    @case('image')
      @php $photo = $media->get((int) ($attrs['mediaId'] ?? 0)); @endphp
      @if($photo)
        <figure class="{{ $frame }}">
          <x-picture src="{{ $photo->path }}" alt="{{ $attrs['decorative'] ?? false ? '' : ($attrs['alt'] ?? $photo->alt) }}" loading="lazy" sizes="(max-width: 767px) calc(100vw - 32px), min(960px, 100vw)" />
          @if(filled($attrs['caption'] ?? null))<figcaption>{{ $attrs['caption'] }}</figcaption>@endif
          @if(filled($attrs['credit'] ?? null))<figcaption>{{ $attrs['credit'] }}</figcaption>@endif
        </figure>
      @else
        <figure class="{{ $frame }}"><p>This photograph is unavailable.</p></figure>
      @endif
      @break
    @case('gallery')
      @php
        $mode = ($attrs['mode'] ?? 'grid') === 'carousel' ? 'carousel' : 'grid';
        $galleryItems = [];
        foreach ($attrs['items'] ?? [] as $galleryItem) {
            if (is_array($galleryItem)) {
                $galleryItems[] = $galleryItem;
            }
        }
        $galleryCount = count($galleryItems);
        $galleryDensity = $galleryCount >= 5 ? 'is-many' : ($galleryCount <= 1 ? 'is-single' : 'is-pair');
        $galleryHeading = trim((string) ($attrs['heading'] ?? ''));
        $galleryHeadingId = 'gallery-heading-'.$loop->index;
      @endphp
      <section class="rich-gallery {{ $frame }} is-{{ $mode }} {{ $galleryDensity }}" @if($galleryHeading !== '') aria-labelledby="{{ $galleryHeadingId }}" @endif>
        @if($galleryHeading !== '' || ($mode === 'carousel' && $galleryCount > 0))
          <header class="rich-gallery__bar">
            @if($galleryHeading !== '')
              <h2 class="rich-gallery__title" id="{{ $galleryHeadingId }}">{{ $galleryHeading }}</h2>
            @endif
            @if($mode === 'carousel' && $galleryCount > 0)
              <div class="rich-gallery__controls">
                <button type="button" class="rich-gallery__control" data-gallery-prev aria-label="Previous photographs" disabled>
                  <i class="bx bx-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="rich-gallery__control" data-gallery-next aria-label="Next photographs">
                  <i class="bx bx-chevron-right" aria-hidden="true"></i>
                </button>
              </div>
            @endif
          </header>
        @endif
        @if($galleryCount === 0)
          <p class="rich-gallery__empty">Add photographs in the Block settings.</p>
        @else
          <div class="rich-gallery__track" tabindex="0">
            @foreach($galleryItems as $item)
              @php
                $photo = $media->get((int) ($item['mediaId'] ?? 0));
                $decorative = (bool) ($item['decorative'] ?? false);
                $caption = trim((string) ($item['caption'] ?? ''));
                $alt = trim((string) ($item['alt'] ?? ''));
                $name = $decorative ? '' : ($caption !== '' ? $caption : $alt);
              @endphp
              <figure class="rich-gallery__card">
                @if($photo)
                  <x-picture src="{{ $photo->path }}" alt="{{ $decorative ? '' : ($alt !== '' ? $alt : $name) }}" loading="lazy" sizes="(max-width: 767px) 78vw, 280px" />
                @else
                  <span class="rich-gallery-empty"></span>
                @endif
                @if($name !== '')
                  <figcaption>{{ $name }}</figcaption>
                @endif
              </figure>
            @endforeach
          </div>
        @endif
      </section>
      @break
    @case('table')
      @php
        $tableHeading = trim((string) ($attrs['heading'] ?? ''));
        $tableRows = [];
        foreach ($attrs['rows'] ?? [] as $tableRow) {
            if (! is_array($tableRow)) {
                continue;
            }
            $tableLabel = trim((string) ($tableRow['label'] ?? ''));
            $tableValue = trim((string) ($tableRow['value'] ?? ''));
            if ($tableLabel === '' && $tableValue === '') {
                continue;
            }
            $tableRows[] = ['label' => $tableLabel, 'value' => $tableValue];
        }
      @endphp
      @if($tableHeading !== '' || $tableRows !== [])
        <section class="rich-spec {{ $frame }}" @if($tableHeading !== '') aria-labelledby="table-heading-{{ $loop->index }}" @endif>
          @if($tableHeading !== '')
            <h2 class="rich-spec__title" id="table-heading-{{ $loop->index }}">{{ $tableHeading }}</h2>
          @endif
          @if($tableRows !== [])
            <table>
              <tbody>
                @foreach($tableRows as $tableRow)
                  <tr>
                    <th scope="row">{{ $tableRow['label'] }}</th>
                    <td>{{ $tableRow['value'] }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          @endif
        </section>
      @endif
      @break
    @case('productSpotlight')
      @php $stone = $products->get((int) ($attrs['productId'] ?? 0)); @endphp
      @if($stone && $stone->is_published)
        <aside class="rich-stone {{ $frame }} is-{{ $attrs['presentation']['layout'] ?? 'image-left' }}">
          @if($stone->catalogueImage())
            <x-picture src="{{ $stone->catalogueImage()->path }}" alt="{{ $stone->catalogueImage()->alt ?: $stone->name }}" loading="lazy" sizes="(max-width: 767px) calc(100vw - 32px), 40vw" />
          @endif
          <div>
            <p class="eyebrow">{{ $attrs['editorial']['eyebrow'] ?? $stone->category?->name }}</p>
            <h2>{{ $stone->name }}</h2>
            @if(($attrs['presentation']['showPrice'] ?? true))<p>Price on request.</p>@endif
            @if(filled($attrs['editorial']['summary'] ?? null))<p>{{ $attrs['editorial']['summary'] }}</p>@endif
            <a href="{{ url('/'.$stone->slug) }}">{{ $attrs['presentation']['ctaLabel'] ?? 'View stone' }}</a>
          </div>
        </aside>
      @else
        <aside class="rich-stone is-unavailable {{ $frame }}">
          <p>{{ $stone ? 'This stone is not available to view.' : 'This stone could not be found.' }}</p>
        </aside>
      @endif
      @break
    @case('workshopStory')
      <section class="rich-quarry {{ $frame }}">
        @if(filled($attrs['processStage'] ?? null))<p class="eyebrow">{{ ucfirst($attrs['processStage']) }}</p>@endif
        @if(filled($attrs['title'] ?? null))<h2>{{ $attrs['title'] }}</h2>@endif
        @if(filled($attrs['body'] ?? null))<p>{{ $attrs['body'] }}</p>@endif
        @foreach($attrs['mediaIds'] ?? [] as $id)
          @php $photo = $media->get((int) $id); @endphp
          @if($photo)<x-picture src="{{ $photo->path }}" alt="{{ $photo->alt }}" loading="lazy" sizes="(max-width: 767px) calc(100vw - 32px), min(960px, 100vw)" />@endif
        @endforeach
      </section>
      @break
    @case('cta')
      <aside class="rich-cta {{ $frame }}">
        @if(filled($attrs['title'] ?? null))<h2>{{ $attrs['title'] }}</h2>@endif
        @if(filled($attrs['body'] ?? null))<p>{{ $attrs['body'] }}</p>@endif
        @if(filled($attrs['buttonText'] ?? null) && filled($attrs['buttonUrl'] ?? null))
          <a class="ris-button" href="{{ $attrs['buttonUrl'] }}">{{ $attrs['buttonText'] }}</a>
        @endif
      </aside>
      @break
  @endswitch
@endforeach
