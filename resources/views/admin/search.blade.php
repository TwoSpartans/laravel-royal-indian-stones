<x-admin.layout title="Search" :description="$longEnough ? 'Results for “'.$term.'”.' : null">
  @if(! $longEnough)
    <div class="ap-card">
      <x-admin.empty icon="search" title="What are you looking for?" text="Type at least two letters in the search box above. You can find products, categories, orders, messages, inquiries, articles and catalogues." />
    </div>
  @elseif($groups === [])
    <div class="ap-card">
      <x-admin.empty icon="search" title="Nothing matched" text="Check the spelling, or try a shorter word, an email address or an order reference." />
    </div>
  @else
    <div class="ap-results">
      @foreach($groups as $group)
        <section class="ap-card" aria-labelledby="results-{{ $loop->index }}">
          <h2 id="results-{{ $loop->index }}">{{ $group['title'] }} ({{ $group['total'] }})</h2>
          <ul>
            @foreach($group['items'] as $item)
              <li>
                <a href="{{ $item['url'] }}">
                  <span><strong>{{ $item['title'] }}</strong><span class="ap-item-note">{{ $item['note'] }}</span></span>
                  <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a>
              </li>
            @endforeach
          </ul>
          @if($group['total'] > count($group['items']))
            <p class="ap-pages">
              Showing the first {{ count($group['items']) }}.
              @if($group['all'])<a href="{{ $group['all'] }}">See all {{ $group['total'] }}</a>@else Type more letters to narrow the list. @endif
            </p>
          @endif
        </section>
      @endforeach
    </div>
  @endif
</x-admin.layout>
