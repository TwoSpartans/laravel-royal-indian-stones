<x-admin.layout title="Applications and projects" description="The photos on the Applications page. Visitors see them in this order.">
  <x-slot:actions>
    <a class="ap-btn" href="{{ url('/project-gallery') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View on website</a>
    <a class="ap-btn ap-btn-primary" href="{{ route('admin.projects.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add photo</a>
  </x-slot:actions>

  <div class="ap-card">
    <x-admin.list-summary :total="$projects->count()" one="photo" many="photos" :selectable="false" />

    @if($projects->isEmpty())
      <x-admin.empty icon="images" title="No photos yet" text="Add a photo that shows where a stone is used.">
        <a class="ap-btn ap-btn-primary" href="{{ route('admin.projects.create') }}">Add photo</a>
      </x-admin.empty>
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Applications and projects</caption>
          <thead>
            <tr>
              <th scope="col">Photo</th>
              <th scope="col">On the website</th>
              <th scope="col">Order</th>
              <th scope="col" class="ap-hide-tablet">Last changed</th>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($projects as $project)
              <tr>
                <td>
                  <div class="ap-item">
                    <span class="ap-item-photo"><x-picture :src="$project->image" alt="" sizes="52px" loading="lazy" /></span>
                    <span>
                      <a class="ap-item-name" href="{{ route('admin.projects.edit', $project) }}">{{ $project->title }}</a>
                      <span class="ap-item-note">{{ $project->caption }}</span>
                    </span>
                  </div>
                </td>
                <td data-label="On the website">
                  @if($project->is_client_project && ! $project->client_permission_received)
                    <x-admin.badge tone="warn">Hidden, no client permission</x-admin.badge>
                  @elseif($project->is_published)
                    <x-admin.badge tone="good">Shown</x-admin.badge>
                  @else
                    <x-admin.badge>Hidden</x-admin.badge>
                  @endif
                </td>
                <td data-label="Order"><x-admin.move :action="route('admin.projects.reorder')" :id="$project->id" :name="$project->title" :first="$loop->first" :last="$loop->last" /></td>
                <td data-label="Last changed" class="is-date ap-hide-tablet"><x-admin.time :at="$project->updated_at" /></td>
                <td>
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ route('admin.projects.edit', $project) }}" aria-label="Edit {{ $project->title }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    <x-admin.delete :action="route('admin.projects.destroy', $project)" :label="'Delete '.$project->title" :title="'Delete '.$project->title.'?'" text="The photo is removed from the Applications page. This cannot be undone." confirm="Delete photo" />
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</x-admin.layout>
