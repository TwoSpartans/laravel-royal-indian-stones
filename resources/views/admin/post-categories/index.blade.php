<x-admin.layout title="Blog topics" description="The groups readers use to find stories on your blog. A topic appears once it has a published story.">
  <div class="ap-columns">
    <div class="ap-card">
      <x-admin.list-summary :total="$categories->count()" one="topic" many="topics" :selectable="false" />
      @if($categories->isEmpty())
        <x-admin.empty icon="tags" title="No topics yet" text="Add your first topic, then choose it when you write a story." />
      @else
        <div class="ap-table-wrap">
          <table class="ap-table">
            <caption class="ap-sr">Blog topics</caption>
            <thead>
              <tr>
                <th scope="col">Name</th>
                <th scope="col">On the blog</th>
                <th scope="col" class="is-number">Articles</th>
                <th scope="col"><span class="ap-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($categories as $category)
                <tr @if($editing?->is($category)) aria-current="true" @endif>
                  <td class="is-lead"><a class="ap-item-name" href="{{ route('admin.post-categories.index', ['edit' => $category->id]) }}#edit">{{ $category->name }}</a></td>
                  <td data-label="On the blog">
                    @if(! $category->is_active)
                      <x-admin.badge>Switched off</x-admin.badge>
                    @elseif($listed->contains($category->id))
                      <x-admin.badge tone="good">Shown</x-admin.badge>
                    @else
                      <x-admin.badge>No published story</x-admin.badge>
                    @endif
                  </td>
                  <td data-label="Articles" class="is-number"><a href="{{ route('admin.posts.index', ['category' => $category->id]) }}" aria-label="{{ $category->posts_count }} articles in {{ $category->name }}">{{ $category->posts_count }}</a></td>
                  <td>
                    <div class="ap-row-actions">
                      <a class="ap-icon-btn" href="{{ route('admin.post-categories.index', ['edit' => $category->id]) }}#edit" aria-label="Edit {{ $category->name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                      <x-admin.delete :action="route('admin.post-categories.destroy', $category)" :label="'Delete '.$category->name" :title="'Delete '.$category->name.'?'" text="Its articles stay on the blog, without this topic. This cannot be undone." confirm="Delete topic" />
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

    <x-admin.section class="ap-aside" id="edit" :title="$editing ? 'Edit topic' : 'Add topic'" plain>
      <form class="ap-card-body ap-form" method="post" action="{{ $editing ? route('admin.post-categories.update', $editing) : route('admin.post-categories.store') }}" data-unsaved>
        @csrf
        @if($editing)@method('PUT')@endif
        <x-admin.input label="Name" name="name" id="category-name" :value="$editing?->name" required maxlength="120" autocomplete="off" :help="$editing ? 'A new name also changes the address of the topic page.' : null" />
        <x-admin.input label="Description (optional)" name="description" rows="3" :value="$editing?->description" maxlength="300" help="One or two sentences, shown at the top of the topic page." />
        <x-admin.input type="number" label="Position" name="position" :value="$editing?->position ?? 0" min="0" max="999" inputmode="numeric" help="Lower numbers come first in the row of topic buttons." />
        <input type="hidden" name="is_active" value="0">
        <x-admin.check label="Show this topic on the blog" name="is_active" :checked="$editing?->is_active ?? true" help="Switched off, the topic page is closed. Its stories stay on the blog." />
        <x-admin.form-actions :label="$editing ? 'Save topic' : 'Add topic'" :cancel="$editing ? route('admin.post-categories.index') : null" />
      </form>
    </x-admin.section>
  </div>
</x-admin.layout>
