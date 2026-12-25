@php
  $filtered = $search !== '' || $categoryId > 0 || $visibility !== '';
  $sortChoices = [
    'name' => 'Name, A to Z',
    '-name' => 'Name, Z to A',
    'material' => 'Material, A to Z',
    '-material' => 'Material, Z to A',
    '-updated' => 'Last changed first',
    'updated' => 'Last changed last',
  ];
@endphp
<x-admin.layout title="Products" description="Every stone in your catalogue. Hidden stones do not appear on the website.">
  <x-slot:actions>
    <a class="ap-btn ap-btn-primary" href="{{ route('admin.products.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add product</a>
  </x-slot:actions>

  <div class="ap-card">
    <nav class="ap-tabs" aria-label="Visibility">
      @foreach(['' => 'All', 'shown' => 'Shown', 'hidden' => 'Hidden'] as $value => $label)
        <a href="{{ route('admin.products.index', [...$listParameters, 'shown' => $value ?: null, 'page' => null]) }}" @if($visibility === $value) aria-current="page" @endif>
          {{ $label }} <span>{{ $tabCounts[$value] }}</span>
        </a>
      @endforeach
    </nav>

    <form class="ap-filters" method="get" action="{{ route('admin.products.index') }}" role="search" aria-label="Products">
      @if($visibility !== '')<input type="hidden" name="shown" value="{{ $visibility }}">@endif
      <x-admin.field class="is-wide" label="Name or colour" name="q" id="product-search">
        <input class="ap-input" id="product-search" type="search" name="q" value="{{ $search }}" maxlength="100">
      </x-admin.field>
      <x-admin.field label="Material" name="category" id="product-material">
        <select class="ap-select" id="product-material" name="category">
          <option value="">All materials</option>
          @foreach($categories as $category)
            <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
          @endforeach
        </select>
      </x-admin.field>
      <x-admin.field class="ap-show-small" label="Sort by" name="sort" id="product-sort">
        <select class="ap-select" id="product-sort" name="sort">
          @foreach($sortChoices as $value => $label)
            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </x-admin.field>
      <x-admin.field class="is-narrow" label="Per page" name="per_page" id="product-per-page">
        <select class="ap-select" id="product-per-page" name="per_page">
          @foreach($pageSizes as $size)
            <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
          @endforeach
        </select>
      </x-admin.field>
      <button class="ap-btn" type="submit">Apply</button>
      @if($filtered)
        <a class="ap-btn ap-btn-quiet" href="{{ route('admin.products.index') }}">Reset filters</a>
      @endif
    </form>

    <div class="ap-list-summary">
      <p>{{ $products->total() }} {{ $products->total() === 1 ? 'stone' : 'stones' }}</p>
      @if($products->isNotEmpty())
        <label class="ap-check ap-only-mobile"><input type="checkbox" data-bulk-all> Select all on this page</label>
      @endif
    </div>

    @if($products->isEmpty())
      @if($filtered)
        <x-admin.empty icon="search" title="No stone matched." text="Try a shorter name, or choose another material." />
      @else
        <x-admin.empty icon="box-seam" title="No products yet" text="Add your first stone with its photographs, finishes and details.">
          <a class="ap-btn ap-btn-primary" href="{{ route('admin.products.create') }}">Add product</a>
        </x-admin.empty>
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Products</caption>
          <thead>
            <tr>
              <th scope="col" class="is-check"><input type="checkbox" data-bulk-all aria-label="Select all stones on this page"></th>
              <x-admin.sort key="name" :sort="$sort">Stone</x-admin.sort>
              <x-admin.sort key="material" :sort="$sort">Material</x-admin.sort>
              <th scope="col">Visibility</th>
              <th scope="col" class="is-number">Photos</th>
              <x-admin.sort key="updated" :sort="$sort" newest-first class="ap-hide-tablet">Last changed</x-admin.sort>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($products as $product)
              @php
                $cover = $product->catalogueImage();
                $photoCount = $product->images->count();
              @endphp
              <tr>
                <td class="is-check"><input type="checkbox" name="products[]" value="{{ $product->id }}" form="product-bulk" data-bulk-item aria-label="Select {{ $product->name }}"></td>
                <td>
                  <div class="ap-item">
                    <span class="ap-item-photo">
                      @if($cover)
                        <x-picture :src="$cover->path" alt="" sizes="52px" loading="lazy" />
                      @else
                        <i class="bi bi-image" aria-hidden="true"></i>
                      @endif
                    </span>
                    <span>
                      <a class="ap-item-name" href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a>
                      @if($product->color)<span class="ap-item-note">{{ $product->color }}</span>@endif
                    </span>
                  </div>
                </td>
                <td data-label="Material">{{ $product->category?->name }}</td>
                <td data-label="Visibility"><x-admin.badge :tone="$product->is_published ? 'good' : null">{{ $product->is_published ? 'Shown' : 'Hidden' }}</x-admin.badge></td>
                <td data-label="Photos" class="is-number">
                  @if($photoCount === 0)<x-admin.badge tone="warn">No photo</x-admin.badge>@else{{ $photoCount }}@endif
                </td>
                <td data-label="Last changed" class="is-date ap-hide-tablet">{{ $product->updated_at?->timezone('Asia/Kolkata')->format('j M Y') }}</td>
                <td>
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ route('admin.products.edit', $product) }}" aria-label="Edit {{ $product->name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    @if($product->is_published)
                      <a class="ap-icon-btn" href="{{ route('site.show', $product->slug) }}" target="_blank" rel="noopener" aria-label="View {{ $product->name }} on the website, opens a new tab" title="View on website"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                    @endif
                    <form method="post" action="{{ route('admin.products.duplicate', $product) }}">
                      @csrf
                      <button class="ap-icon-btn" type="submit" aria-label="Duplicate {{ $product->name }}" title="Duplicate"><i class="bi bi-files" aria-hidden="true"></i></button>
                    </form>
                    <form method="post" action="{{ route('admin.products.destroy', [$product, ...$listParameters]) }}" data-confirm="Delete {{ $product->name }}?" data-confirm-text="It will leave the catalogue and its page will stop working. Photographs that no other stone uses are removed too. This cannot be undone." data-confirm-action="Delete stone">
                      @csrf
                      @method('DELETE')
                      <button class="ap-icon-btn is-danger" type="submit" aria-label="Delete {{ $product->name }}" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <form class="ap-bulk" id="product-bulk" method="post" action="{{ route('admin.products.bulk', $listParameters) }}" data-bulk hidden>
        @csrf
        <strong aria-live="polite"><span data-bulk-count>0 selected</span></strong>
        <button class="ap-btn" type="submit" name="action" value="show">Show</button>
        <button class="ap-btn" type="submit" name="action" value="hide">Hide</button>
        <span class="ap-bulk-move">
          <label class="ap-sr" for="bulk-material">Move to material</label>
          <select class="ap-select" id="bulk-material" name="category_id">
            <option value="">Move to material</option>
            @foreach($categories as $category)
              <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
          </select>
          <button class="ap-btn" type="submit" name="action" value="move">Move</button>
        </span>
        <button class="ap-btn ap-btn-danger" type="submit" name="action" value="delete" data-confirm="Delete the selected stones?" data-confirm-text="Number selected: :count. They will leave the catalogue and their pages will stop working. Photographs that no other stone uses are removed too. This cannot be undone." data-confirm-action="Delete">Delete</button>
        <button class="ap-btn" type="button" data-bulk-clear>Clear</button>
      </form>

      {{ $products->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
