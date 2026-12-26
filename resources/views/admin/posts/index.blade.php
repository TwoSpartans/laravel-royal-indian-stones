@php $filtered = $list->search !== '' || $categoryId > 0 || $status !== ''; @endphp
<x-admin.layout title="Articles" description="Everything written for your blog. Open an article to edit it in Blog Studio.">
  <x-slot:actions>
    <a class="ap-btn ap-btn-primary" href="{{ route('admin.posts.studio.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> New article</a>
  </x-slot:actions>

  <div class="ap-card">
    <x-admin.filter-tabs label="Article status" route="admin.posts.index" parameter="status" :list="$list" :current="$status" :tabs="['' => 'All', 'published' => 'Published', 'draft' => 'Drafts', 'scheduled' => 'Scheduled', 'schedule_failed' => 'Schedule failed']" :counts="$statusCounts" />

    <form class="ap-filters" method="get" action="{{ route('admin.posts.index') }}" role="search" aria-label="Articles">
      @if($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
      <x-admin.field class="is-wide" label="Title or page address" name="q" id="article-search">
        <input class="ap-input" id="article-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
      </x-admin.field>
      <x-admin.field label="Topic" name="category" id="article-category">
        <select class="ap-select" id="article-category" name="category">
          <option value="">All topics</option>
          @foreach($categories as $id => $name)
            <option value="{{ $id }}" @selected($categoryId === $id)>{{ $name }}</option>
          @endforeach
        </select>
      </x-admin.field>
      <x-admin.list-options :list="$list" :sorts="['-date' => 'Newest first', 'date' => 'Oldest first', 'title' => 'Title, A to Z', '-title' => 'Title, Z to A', '-comments' => 'Most comments first', 'comments' => 'Fewest comments first', '-views' => 'Most views first', 'views' => 'Fewest views first']" />
      @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.posts.index') }}">Reset filters</a>@endif
    </form>

    <x-admin.list-summary :total="$posts->total()" one="article" many="articles" :selectable="false" />

    @if($posts->isEmpty())
      @if($filtered)
        <x-admin.empty icon="search" title="No article matched." text="Try a shorter word, or reset the filters." />
      @else
        <x-admin.empty icon="journal-text" title="No articles yet" text="Write your first article in Blog Studio. It stays a draft until you publish it.">
          <a class="ap-btn ap-btn-primary" href="{{ route('admin.posts.studio.create') }}">New article</a>
        </x-admin.empty>
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Articles</caption>
          <thead>
            <tr>
              <x-admin.sort key="title" :sort="$list->sort">Article</x-admin.sort>
              <th scope="col">Topic</th>
              <th scope="col">Status</th>
              <x-admin.sort key="date" :sort="$list->sort" newest-first>Date</x-admin.sort>
              <x-admin.sort key="views" :sort="$list->sort" newest-first class="is-number ap-hide-tablet">Views</x-admin.sort>
              <x-admin.sort key="comments" :sort="$list->sort" newest-first class="is-number ap-hide-tablet">Comments</x-admin.sort>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($posts as $post)
              @php
                $cover = is_string($post->image) && $post->image !== '' && is_file(public_path($post->image)) ? $post->image : null;
                [$tone, $label] = match (true) {
                    $post->status === 'scheduled' => ['info', 'Scheduled'],
                    $post->status === 'schedule_failed' => ['bad', 'Schedule failed'],
                    $post->status === 'draft' => ['warn', 'Draft'],
                    $post->is_published => ['good', 'Shown'],
                    default => [null, 'Hidden'],
                };
              @endphp
              <tr>
                <td>
                  <div class="ap-item">
                    <span class="ap-item-photo">
                      @if($cover)
                        <x-picture :src="$cover" alt="" sizes="52px" loading="lazy" />
                      @else
                        <i class="bi bi-image" aria-hidden="true"></i>
                      @endif
                    </span>
                    <a class="ap-item-name" href="{{ route('admin.posts.studio', $post) }}">{{ $post->title }}</a>
                  </div>
                </td>
                <td data-label="Topic">{{ $post->postCategory?->name ?: 'None' }}</td>
                <td data-label="Status">
                  <x-admin.badge :tone="$tone">{{ $label }}</x-admin.badge>
                  @if($post->status === 'schedule_failed' && $post->schedule_failure_reason)<span class="ap-item-note">{{ $post->schedule_failure_reason }}</span>@endif
                  @if($post->status === 'scheduled' && $post->scheduled_for)<span class="ap-item-note"><x-admin.time :at="$post->scheduled_for" clock /></span>@endif
                </td>
                <td data-label="Date" class="is-date">{{ $post->published_on?->format('j M Y') ?: 'No date' }}</td>
                <td data-label="Views" class="is-number ap-hide-tablet">{{ number_format((int) $post->view_count) }}</td>
                <td data-label="Comments" class="is-number ap-hide-tablet">{{ $post->comments_count }}</td>
                <td>
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ route('admin.posts.studio', $post) }}" aria-label="Edit {{ $post->title }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    @if($post->isLive())
                      <a class="ap-icon-btn" href="{{ url('/'.$post->slug) }}" target="_blank" rel="noopener" aria-label="View {{ $post->title }} on the website, opens a new tab" title="View on website"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                    @endif
                    <x-admin.delete :action="route('admin.posts.destroy', [$post, ...$list->parameters])" :label="'Delete '.$post->title" :title="'Delete “'.$post->title.'”?'" text="The article, its comments and the photos only it uses are removed. This cannot be undone." confirm="Delete article" />
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      {{ $posts->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
