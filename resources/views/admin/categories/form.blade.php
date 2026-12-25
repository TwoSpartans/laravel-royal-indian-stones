@php
  $isEdit = $category->exists;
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
          <x-admin.input label="Introduction" name="introduction" id="introduction" :value="$category->introduction" rows="6" maxlength="5000" help="Shown at the top of the material page." />
          <x-admin.input label="Short description" name="description" id="description" :value="$category->description" rows="3" maxlength="2000" help="Used in search results, and on the page when there is no introduction." />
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
