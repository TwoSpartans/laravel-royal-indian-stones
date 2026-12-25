@php $filtered = $list->search !== '' || $categoryId > 0; @endphp
<x-admin.layout title="Sample products" description="Which stones customers can order as a sample. Each stone follows its category unless you give it its own settings.">
  <div class="ap-stack">
    <x-admin.section title="Category defaults" text="These apply to every stone in the category." plain>
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Category defaults</caption>
          <thead>
            <tr>
              <th scope="col">Category</th>
              <th scope="col">Kind of sample</th>
              <th scope="col">Sample size</th>
              <th scope="col">Offered</th>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($categories as $category)
              @php $form = 'category-'.$category->id; @endphp
              <tr>
                <td class="is-lead"><strong class="ap-item-subject">{{ $category->name }}</strong></td>
                <td data-label="Kind of sample">
                  <select class="ap-select" name="sample_mode" form="{{ $form }}" aria-label="Kind of sample for {{ $category->name }}">
                    @foreach(\App\Enums\SampleMode::cases() as $mode)
                      <option value="{{ $mode->value }}" @selected($category->sampleProfile?->sample_mode === $mode)>{{ $mode->label() }}</option>
                    @endforeach
                  </select>
                </td>
                <td data-label="Sample size"><input class="ap-input" name="sample_dimensions" form="{{ $form }}" value="{{ $category->sampleProfile?->sample_dimensions }}" placeholder="{{ $defaultSize }}" maxlength="120" autocomplete="off" aria-label="Sample size for {{ $category->name }}"></td>
                <td data-label="Offered"><label class="ap-check"><input type="checkbox" name="samples_enabled" value="1" form="{{ $form }}" @checked($category->sampleProfile?->samples_enabled)> Customers can order</label></td>
                <td>
                  <form class="ap-row-actions" id="{{ $form }}" method="post" action="{{ route('admin.sample-categories.update', $category) }}" data-unsaved>
                    @csrf
                    @method('PUT')
                    <button class="ap-btn is-small" type="submit" aria-label="Save {{ $category->name }}">Save</button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </x-admin.section>

    <x-admin.section title="Stones" text="Open a stone to give it its own sample settings." plain>
      <form class="ap-filters" method="get" action="{{ route('admin.sample-products.index') }}" role="search" aria-label="Stones">
        <x-admin.field class="is-wide" label="Name" name="q" id="sample-search">
          <input class="ap-input" id="sample-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
        </x-admin.field>
        <x-admin.field label="Category" name="category" id="sample-category">
          <select class="ap-select" id="sample-category" name="category">
            <option value="">All categories</option>
            @foreach($categories as $category)
              <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
            @endforeach
          </select>
        </x-admin.field>
        <x-admin.list-options :list="$list" :sorts="['name' => 'Name, A to Z', '-name' => 'Name, Z to A']" />
        @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.sample-products.index') }}">Reset filters</a>@endif
      </form>
      <x-admin.list-summary :total="$products->total()" one="stone" many="stones" :selectable="false" />
      @if($products->isEmpty())
        <x-admin.empty icon="search" title="No stone matched." text="Try a shorter name, or choose another category." />
      @else
        <div class="ap-table-wrap">
          <table class="ap-table">
            <caption class="ap-sr">Stones</caption>
            <thead>
              <tr>
                <x-admin.sort key="name" :sort="$list->sort">Stone</x-admin.sort>
                <th scope="col">Category</th>
                <th scope="col">Samples</th>
                <th scope="col">Settings</th>
                <th scope="col"><span class="ap-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($products as $product)
                @php $cover = $product->catalogueImage(); @endphp
                <tr>
                  <td>
                    <div class="ap-item">
                      <span class="ap-item-photo">
                        @if($cover)<x-picture :src="$cover->path" alt="" sizes="52px" loading="lazy" />@else<i class="bi bi-image" aria-hidden="true"></i>@endif
                      </span>
                      <a class="ap-item-name" href="{{ route('admin.sample-products.edit', $product) }}">{{ $product->name }}</a>
                    </div>
                  </td>
                  <td data-label="Category">{{ $product->category?->name }}</td>
                  <td data-label="Samples"><x-admin.badge :tone="$offered[$product->id] ? 'good' : null">{{ $offered[$product->id] ? 'Can be ordered' : 'Not offered' }}</x-admin.badge></td>
                  <td data-label="Settings">{{ $product->sampleConfig ? 'Its own' : 'From the category' }}</td>
                  <td>
                    <div class="ap-row-actions">
                      <a class="ap-icon-btn" href="{{ route('admin.sample-products.edit', $product) }}" aria-label="Sample settings for {{ $product->name }}" title="Sample settings"><i class="bi bi-sliders" aria-hidden="true"></i></a>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        {{ $products->links('admin.partials.pagination') }}
      @endif
    </x-admin.section>
  </div>
</x-admin.layout>
