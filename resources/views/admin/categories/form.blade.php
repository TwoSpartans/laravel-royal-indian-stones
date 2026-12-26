@php
  $isEdit = $category->exists;
  $questionRows = [...(session()->hasOldInput() ? array_values((array) old('questions', [])) : ($category->questions ?? [])), [], []];
@endphp
<x-admin.layout :title="$isEdit ? $category->name : 'Add category'" description="The name, words and cover photo of one material page." :breadcrumbs="['Categories' => route('admin.categories.index')]">
  @if($isEdit)
    <x-slot:actions>
      <a class="ap-btn" href="{{ route('admin.products.index', ['category' => $category->id]) }}">See its stones</a>
      <a class="ap-btn" href="{{ url('/'.$category->slug) }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View on website</a>
    </x-slot:actions>
  @endif

  <form method="post" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}" data-unsaved>
    @csrf
    @if($isEdit)@method('PUT')@endif
    <div class="ap-columns">
      <div class="ap-stack">
        <x-admin.section title="Name and address">
          <div class="ap-form-row">
            <x-admin.input label="Name" name="name" id="name" :value="$category->name" required maxlength="120" autocomplete="off" />
            <x-admin.input label="Page address" name="slug" id="slug" :value="$category->slug" maxlength="200" autocomplete="off" help="For example sandstone. Leave it empty to build it from the name." />
          </div>
        </x-admin.section>
        <x-admin.section title="Words on the page">
          <x-admin.input label="Heading" name="heading" id="heading" :value="$category->heading" maxlength="120" autocomplete="off" help="The large heading of the page. The name is shown while this is empty." />
          <x-admin.input label="Introduction" name="introduction" id="introduction" :value="$category->introduction" rows="8" maxlength="5000" help="Shown at the top of the material page. A blank line starts a new paragraph. Write {stone_count} for the number of stones." />
          <x-admin.input label="Short description" name="description" id="description" :value="$category->description" rows="3" maxlength="2000" help="Used in search results, and on the page when there is no introduction." />
        </x-admin.section>
        <x-admin.section title="Below the stones">
          <x-admin.check label="Show a table that compares the stones" name="show_comparison" :checked="(bool) $category->show_comparison" help="The table is made from the details saved on each stone." />
        </x-admin.section>
        <x-admin.section title="Questions from buyers" text="Trade terms can be written as {minimum_order}, {container_quantity}, {time_to_port}, {port}, {inspection} or {samples}, so they follow the settings. Save to get more empty rows.">
          @foreach($questionRows as $index => $entry)
            <x-admin.input :label="'Question '.($index + 1)" :name="'questions['.$index.'][question]'" :value="$entry['question'] ?? ''" maxlength="255" autocomplete="off" />
            <x-admin.input :label="'Answer '.($index + 1)" :name="'questions['.$index.'][answer]'" :value="$entry['answer'] ?? ''" rows="3" maxlength="2000" />
          @endforeach
        </x-admin.section>
      </div>
      <div class="ap-stack ap-aside">
        <x-admin.section title="Cover photo">
          <x-admin.photo-field :label="$category->image ? 'Replace the photo' : 'Choose a photo'" name="cover" :current="$category->image" help="JPG, PNG or WebP, up to 5 MB." remove="remove_cover" remove-label="Remove the current photo" />
        </x-admin.section>
        <x-admin.section title="Place in the list">
          <x-admin.input label="Position" name="position" id="position" type="number" min="0" max="9999" :value="$category->position ?? 0" help="Lower numbers appear first. The arrows in the category list change this for you." />
        </x-admin.section>
      </div>
    </div>
    <x-admin.save-bar :label="$isEdit ? 'Save category' : 'Add category'" :cancel="route('admin.categories.index')" />
  </form>
</x-admin.layout>
