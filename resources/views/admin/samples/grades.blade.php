<x-admin.layout title="Size grades" description="Sizes, weights and prices for stones sold by weight. Set the category first. A single stone can have its own values.">
  @if($categories->isEmpty())
    <div class="ap-card"><x-admin.empty icon="rulers" title="No categories sold by weight" text="Size grades are used for pebbles, cobbles and chips. Add one of those categories first." /></div>
  @else
    <div class="ap-stack">
      <div class="ap-card">
        <form class="ap-filters is-last" method="get" action="{{ route('admin.sample-grades.index') }}" aria-label="What to edit">
          <x-admin.field class="is-wide" label="Category" name="category" id="category">
            <select class="ap-select" id="category" name="category">
              @foreach($categories as $item)
                <option value="{{ $item->id }}" @selected($category->is($item))>{{ $item->name }}</option>
              @endforeach
            </select>
          </x-admin.field>
          <x-admin.field class="is-wide" label="Stone" name="product" id="product">
            <select class="ap-select" id="product" name="product">
              <option value="">All of them (category values)</option>
              @foreach($products as $item)
                <option value="{{ $item->id }}" @selected($product?->is($item))>{{ $item->name }}</option>
              @endforeach
            </select>
          </x-admin.field>
          <button class="ap-btn" type="submit">Show</button>
          @if($product)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.sample-grades.index', ['category' => $category->id]) }}">Back to {{ $category->name }}</a>@endif
        </form>
      </div>

      <form method="post" action="{{ $product ? route('admin.sample-grades.products.update', $product) : route('admin.sample-grades.categories.update', $category) }}" data-unsaved>
        @csrf
        @method('PUT')
        <div class="ap-stack">
          @if($product)
            <x-admin.alert class="is-flush"><strong>You are editing {{ $product->name }} only.</strong> Leave a field empty to keep the {{ $category->name }} value, shown in grey.</x-admin.alert>
          @else
            <x-admin.alert class="is-flush"><strong>You are editing every stone in {{ $category->name }}.</strong> A stone with its own values keeps them.</x-admin.alert>
          @endif
          @foreach($grades as $grade)
            @php
              $default = $categoryGrades->get($grade->id);
              $row = $product ? $productGrades->get($grade->id) : $default;
              $field = fn (string $name): string => 'grades['.$grade->id.']['.$name.']';
              $hint = fn (string $name) => $product ? $default?->{$name} : null;
              $available = $product && $row?->is_available === null ? $default?->is_available : $row?->is_available;
            @endphp
            <x-admin.section :title="$grade->name">
              <x-slot:aside><x-admin.badge :tone="$available ? 'good' : null">{{ $available ? 'Can be ordered' : 'Not offered' }}</x-admin.badge></x-slot:aside>
              <div class="ap-form-row is-dense">
                <x-admin.input label="Smallest" :name="$field('min_dimension')" :value="$row?->min_dimension" :placeholder="$hint('min_dimension')" inputmode="decimal" autocomplete="off" />
                <x-admin.input label="Largest" :name="$field('max_dimension')" :value="$row?->max_dimension" :placeholder="$hint('max_dimension')" inputmode="decimal" autocomplete="off" />
                <x-admin.input label="Unit" :name="$field('measurement_unit')" :value="$product ? $row?->measurement_unit : ($row?->measurement_unit ?: 'mm')" :placeholder="$hint('measurement_unit')" maxlength="20" autocomplete="off" />
                <x-admin.input label="Exact size" :name="$field('exact_dimensions')" :value="$row?->exact_dimensions" :placeholder="$hint('exact_dimensions')" maxlength="120" autocomplete="off" />
                <x-admin.input label="Finishes, separated by commas" :name="$field('finishes')" :value="implode(', ', $row?->finishes ?? [])" :placeholder="implode(', ', $hint('finishes') ?? [])" maxlength="255" autocomplete="off" />
              </div>
              <div class="ap-form-row is-dense">
                <x-admin.input label="Lightest sample (kg)" :name="$field('min_weight_kg')" :value="$row?->min_weight_kg" :placeholder="$hint('min_weight_kg')" inputmode="decimal" autocomplete="off" />
                <x-admin.input label="Heaviest sample (kg)" :name="$field('max_weight_kg')" :value="$row?->max_weight_kg" :placeholder="$hint('max_weight_kg')" inputmode="decimal" autocomplete="off" />
                <x-admin.input label="Weight step (kg)" :name="$field('weight_increment_kg')" :value="$row?->weight_increment_kg" :placeholder="$hint('weight_increment_kg')" inputmode="decimal" autocomplete="off" />
                <x-admin.input label="First price (USD)" :name="$field('base_price')" :value="$row?->base_price" :placeholder="$hint('base_price')" inputmode="decimal" autocomplete="off" />
                <x-admin.input label="Each extra kg (USD)" :name="$field('additional_price_per_kg')" :value="$row?->additional_price_per_kg" :placeholder="$hint('additional_price_per_kg')" inputmode="decimal" autocomplete="off" />
              </div>
              @if($product)
                <x-admin.select label="Can customers order this grade?" :name="$field('is_available')" :options="['' => 'Follow the category', '1' => 'Yes', '0' => 'No']" :value="$row?->is_available === null ? '' : (int) $row->is_available" />
              @else
                <x-admin.check label="Customers can order this grade" :name="$field('is_available')" :checked="(bool) $row?->is_available" />
              @endif
            </x-admin.section>
          @endforeach
        </div>
        <x-admin.save-bar :label="$product ? 'Save this stone' : 'Save '.$category->name" />
      </form>
    </div>
  @endif
</x-admin.layout>
