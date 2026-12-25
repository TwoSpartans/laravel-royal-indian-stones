<x-admin.layout title="Blog categories" description="The groups readers use to find articles on your blog.">
  <div class="ap-columns">
    <div class="ap-card">
      <x-admin.list-summary :total="$categories->count()" one="category" many="categories" :selectable="false" />
      @if($categories->isEmpty())
        <x-admin.empty icon="tags" title="No categories yet" text="Add your first category, then choose it when you write an article." />
      @else
        <div class="ap-table-wrap">
          <table class="ap-table">
            <caption class="ap-sr">Blog categories</caption>
            <thead>
              <tr>
                <th scope="col">Name</th>
                <th scope="col" class="is-number">Articles</th>
                <th scope="col"><span class="ap-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($categories as $category)
                <tr @if($editing?->is($category)) aria-current="true" @endif>
                  <td class="is-lead"><a class="ap-item-name" href="{{ route('admin.post-categories.index', ['edit' => $category->id]) }}#edit">{{ $category->name }}</a></td>
                  <td data-label="Articles" class="is-number"><a href="{{ route('admin.posts.index', ['category' => $category->id]) }}" aria-label="{{ $category->posts_count }} articles in {{ $category->name }}">{{ $category->posts_count }}</a></td>
                  <td>
                    <div class="ap-row-actions">
                      <a class="ap-icon-btn" href="{{ route('admin.post-categories.index', ['edit' => $category->id]) }}#edit" aria-label="Rename {{ $category->name }}" title="Rename"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                      <x-admin.delete :action="route('admin.post-categories.destroy', $category)" :label="'Delete '.$category->name" :title="'Delete '.$category->name.'?'" text="Its articles stay on the blog, without a category. This cannot be undone." confirm="Delete category" />
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

    <x-admin.section class="ap-aside" id="edit" :title="$editing ? 'Rename category' : 'Add category'" plain>
      <form class="ap-card-body ap-form" method="post" action="{{ $editing ? route('admin.post-categories.update', $editing) : route('admin.post-categories.store') }}" data-unsaved>
        @csrf
        @if($editing)@method('PUT')@endif
        <x-admin.input label="Name" name="name" id="category-name" :value="$editing?->name" required maxlength="120" autocomplete="off" />
        <x-admin.form-actions :label="$editing ? 'Save name' : 'Add category'" :cancel="$editing ? route('admin.post-categories.index') : null" />
      </form>
    </x-admin.section>
  </div>
</x-admin.layout>
