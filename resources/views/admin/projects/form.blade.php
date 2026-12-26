@php $isEdit = $project->exists; @endphp
<x-admin.layout :title="$isEdit ? $project->title : 'Add photo'" description="One photo on the Applications page, with the words beside it." :breadcrumbs="['Applications and projects' => route('admin.projects.index')]">
  @if($isEdit)
    <x-slot:actions>
      <a class="ap-btn" href="{{ url('/project-gallery') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View on website</a>
    </x-slot:actions>
  @endif

  <form method="post" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.projects.update', $project) : route('admin.projects.store') }}" data-unsaved>
    @csrf
    @if($isEdit)@method('PUT')@endif
    <div class="ap-columns">
      <div class="ap-stack">
        <x-admin.section title="Words beside the photo" text="Do not write the name of a client, school or country here without permission.">
          <x-admin.input label="Title" name="title" id="title" :value="$project->title" required maxlength="120" autocomplete="off" help="For example Dholpur beige building." />
          <x-admin.input label="Caption" name="caption" id="caption" :value="$project->caption" required maxlength="255" autocomplete="off" help="Name the stone, its finish and where it is used. For example Dholpur beige sandstone, honed, exterior wall cladding." />
          <x-admin.input label="Photo description" name="alt" id="alt" :value="$project->alt" required maxlength="255" autocomplete="off" help="Say what the photo shows, for people who cannot see it." />
        </x-admin.section>
        <x-admin.section title="Client project" text="The details below are shown only for a client project with permission. Empty details stay hidden.">
          <x-admin.check label="This photo shows a client project" name="is_client_project" :checked="(bool) $project->is_client_project" />
          <x-admin.check label="Client permission received" name="client_permission_received" :checked="(bool) $project->client_permission_received" help="Tick this only when the client agreed in writing. The project cannot be shown before that." />
          <div class="ap-form-row">
            <x-admin.input label="Stone" name="stone" id="stone" :value="$project->stone" maxlength="120" autocomplete="off" />
            <x-admin.input label="Finish" name="finish" id="finish" :value="$project->finish" maxlength="120" autocomplete="off" />
          </div>
          <div class="ap-form-row">
            <x-admin.input label="Area" name="area" id="area" :value="$project->area" maxlength="60" autocomplete="off" help="For example 450 m²." />
            <x-admin.input label="Country" name="country" id="country" :value="$project->country" maxlength="80" autocomplete="off" />
            <x-admin.input label="Year" name="year" id="year" :value="$project->year" maxlength="4" inputmode="numeric" autocomplete="off" />
          </div>
        </x-admin.section>
      </div>
      <div class="ap-stack ap-aside">
        <x-admin.section title="Show on the website">
          <x-admin.check label="Show this photo" name="is_published" :checked="$isEdit && $project->is_published" help="New photos stay hidden until you tick this." />
        </x-admin.section>
        <x-admin.section title="Photo">
          <x-admin.photo-field :label="$project->image ? 'Replace the photo' : 'Choose a photo'" name="photo" :current="$project->image" help="JPG, PNG or WebP, up to 5 MB. A new photo is saved under a plain name made from the title." />
        </x-admin.section>
      </div>
    </div>
    <x-admin.save-bar :label="$isEdit ? 'Save photo' : 'Add photo'" :cancel="route('admin.projects.index')" />
  </form>
</x-admin.layout>
