<x-admin.layout title="Categories" description="The materials in your public catalogue. Visitors see them in this order.">
  <x-slot:actions>
    <a class="ap-btn ap-btn-primary" href="{{ route('admin.categories.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add category</a>
  </x-slot:actions>

  <div class="ap-card">
    <x-admin.list-summary :total="$categories->count()" one="category" many="categories" :selectable="false" />

    @if($categories->isEmpty())
      <x-admin.empty icon="grid" title="No categories yet" text="Add a material such as sandstone, then add its stones.">
        <a class="ap-btn ap-btn-primary" href="{{ route('admin.categories.create') }}">Add category</a>
      </x-admin.empty>
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Categories</caption>
          <thead>
            <tr>
              <th scope="col">Material</th>
              <th scope="col">Page address</th>
              <th scope="col" class="is-number">Stones</th>
              <th scope="col">Order</th>
              <th scope="col" class="ap-hide-tablet">Last changed</th>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($categories as $category)
              <tr>
                <td>
                  <div class="ap-item">
                    <span class="ap-item-photo">
                      @if($category->image)
                        <x-picture :src="$category->image" alt="" sizes="52px" loading="lazy" />
                      @else
                        <i class="bi bi-image" aria-hidden="true"></i>
                      @endif
                    </span>
                    <span>
                      <a class="ap-item-name" href="{{ route('admin.categories.edit', $category) }}">{{ $category->name }}</a>
                      @unless($category->image)<span class="ap-item-note">No cover photo</span>@endunless
                    </span>
                  </div>
                </td>
                <td data-label="Page address">/{{ $category->slug }}</td>
                <td data-label="Stones" class="is-number"><a href="{{ route('admin.products.index', ['category' => $category->id]) }}" aria-label="{{ $category->products_count }} stones in {{ $category->name }}">{{ $category->products_count }}</a></td>
                <td data-label="Order"><x-admin.move :action="route('admin.categories.reorder')" :id="$category->id" :name="$category->name" :first="$loop->first" :last="$loop->last" /></td>
                <td data-label="Last changed" class="is-date ap-hide-tablet"><x-admin.time :at="$category->updated_at" /></td>
                <td>
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ route('admin.categories.edit', $category) }}" aria-label="Edit {{ $category->name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    <a class="ap-icon-btn" href="{{ url('/'.$category->slug) }}" target="_blank" rel="noopener" aria-label="View {{ $category->name }} on the website, opens a new tab" title="View on website"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                    @if($category->products_count > 0)
                      <button class="ap-icon-btn" type="button" disabled aria-label="{{ $category->name }} cannot be deleted while it has stones" title="Move or delete its stones first"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    @else
                      <x-admin.delete :action="route('admin.categories.destroy', $category)" :label="'Delete '.$category->name" :title="'Delete '.$category->name.'?'" text="Its page will stop working and its cover photo is removed. This cannot be undone." confirm="Delete category" />
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="ap-card-note">A category can be deleted once it has no stones.</p>
    @endif
  </div>
</x-admin.layout>
