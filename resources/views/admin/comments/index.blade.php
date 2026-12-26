@php $filtered = $list->search !== '' || $status !== ''; @endphp
<x-admin.layout title="Comments" description="What readers write under your articles. A comment appears on the website after you approve it.">
  <div class="ap-card">
    <x-admin.filter-tabs label="Comment status" route="admin.comments.index" parameter="status" :list="$list" :current="$status" :tabs="['' => 'All', 'pending' => 'Waiting', 'approved' => 'Approved']" :counts="$statusCounts" />

    <form class="ap-filters" method="get" action="{{ route('admin.comments.index') }}" role="search" aria-label="Comments">
      @if($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
      <x-admin.field class="is-wide" label="Name, email or words in the comment" name="q" id="comment-search">
        <input class="ap-input" id="comment-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
      </x-admin.field>
      <x-admin.list-options :list="$list" :sorts="['-received' => 'Newest first', 'received' => 'Oldest first', 'name' => 'Name, A to Z', '-name' => 'Name, Z to A']" />
      @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.comments.index') }}">Reset filters</a>@endif
    </form>

    <x-admin.list-summary :total="$comments->total()" one="comment" many="comments" />

    @if($comments->isEmpty())
      @if($filtered)
        <x-admin.empty icon="search" title="No comment matched." text="Try a shorter word, or reset the filters." />
      @else
        <x-admin.empty icon="chat-left-text" title="No comments yet" text="Comments from your readers will wait here for your decision." />
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Comments</caption>
          <thead>
            <tr>
              <th scope="col" class="is-check"><input type="checkbox" data-bulk-all aria-label="Select all comments on this page"></th>
              <x-admin.sort key="name" :sort="$list->sort">From</x-admin.sort>
              <th scope="col">Comment</th>
              <th scope="col">Status</th>
              <x-admin.sort key="received" :sort="$list->sort" newest-first>Received</x-admin.sort>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($comments as $comment)
              <tr>
                <td class="is-check"><input type="checkbox" name="comments[]" value="{{ $comment->id }}" form="comment-bulk" data-bulk-item aria-label="Select the comment from {{ $comment->name }}"></td>
                <td class="is-lead">
                  <strong class="ap-item-subject">{{ $comment->name }}</strong>
                  <span class="ap-item-note">{{ $comment->email }}</span>
                </td>
                <td class="is-text is-long">
                  <span class="ap-prose">{{ $comment->body }}</span>
                  <span class="ap-item-note">
                    @if($comment->post)
                      On <a href="{{ route('admin.posts.studio', $comment->post) }}">{{ $comment->post->title }}</a>
                    @else
                      On an article that was removed
                    @endif
                  </span>
                </td>
                <td data-label="Status"><x-admin.badge :tone="$comment->approved ? 'good' : 'warn'">{{ $comment->approved ? 'Approved' : 'Waiting' }}</x-admin.badge></td>
                <td data-label="Received" class="is-date"><x-admin.time :at="$comment->created_at" /></td>
                <td>
                  <div class="ap-row-actions">
                    @unless($comment->approved)
                      <form method="post" action="{{ route('admin.comments.approve', [$comment, ...$list->parameters]) }}">
                        @csrf
                        <button class="ap-btn is-small" type="submit" aria-label="Approve the comment from {{ $comment->name }}">Approve</button>
                      </form>
                    @endunless
                    <x-admin.delete :action="route('admin.comments.destroy', [$comment, ...$list->parameters])" :label="'Delete the comment from '.$comment->name" :title="'Delete the comment from '.$comment->name.'?'" confirm="Delete comment" />
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <form class="ap-bulk" id="comment-bulk" method="post" action="{{ route('admin.comments.bulk', $list->parameters) }}" data-bulk hidden>
        @csrf
        <strong aria-live="polite" data-bulk-count>0 selected</strong>
        <button class="ap-btn" type="submit" name="action" value="approve">Approve</button>
        <button class="ap-btn ap-btn-danger" type="submit" name="action" value="delete" data-confirm="Delete the selected comments?" data-confirm-text="Number selected: :count. This cannot be undone." data-confirm-action="Delete">Delete</button>
        <button class="ap-btn" type="button" data-bulk-clear>Clear</button>
      </form>

      {{ $comments->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
