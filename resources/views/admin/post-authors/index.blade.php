<x-admin.layout title="Blog authors" description="The names shown on your stories. Each author has a page with their stories.">
  <div class="ap-columns">
    <div class="ap-card">
      <x-admin.list-summary :total="$authors->count()" one="author" many="authors" :selectable="false" />
      @if($authors->isEmpty())
        <x-admin.empty icon="person" title="No authors yet" text="Add an author, then choose them when you write a story." />
      @else
        <div class="ap-table-wrap">
          <table class="ap-table">
            <caption class="ap-sr">Blog authors</caption>
            <thead>
              <tr>
                <th scope="col">Name</th>
                <th scope="col">Role</th>
                <th scope="col" class="is-number">Stories</th>
                <th scope="col"><span class="ap-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($authors as $author)
                <tr @if($editing?->is($author)) aria-current="true" @endif>
                  <td class="is-lead"><a class="ap-item-name" href="{{ route('admin.post-authors.index', ['edit' => $author->id]) }}#edit">{{ $author->name }}</a></td>
                  <td data-label="Role">{{ $author->role ?: ($author->is_company ? 'Company' : 'Not set') }}</td>
                  <td data-label="Stories" class="is-number">{{ $author->posts_count }}</td>
                  <td>
                    <div class="ap-row-actions">
                      <a class="ap-icon-btn" href="{{ route('admin.post-authors.index', ['edit' => $author->id]) }}#edit" aria-label="Edit {{ $author->name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                      @unless($author->is_company)
                        <x-admin.delete :action="route('admin.post-authors.destroy', $author)" :label="'Delete '.$author->name" :title="'Delete '.$author->name.'?'" text="Their stories stay on the blog, signed by the company. This cannot be undone." confirm="Delete author" />
                      @endunless
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

    <x-admin.section class="ap-aside" id="edit" :title="$editing ? 'Edit author' : 'Add author'" plain>
      <form class="ap-card-body ap-form" method="post" enctype="multipart/form-data" action="{{ $editing ? route('admin.post-authors.update', $editing) : route('admin.post-authors.store') }}" data-unsaved>
        @csrf
        @if($editing)@method('PUT')@endif
        <x-admin.input label="Name" name="name" id="author-name" :value="$editing?->name" required maxlength="120" autocomplete="off" />
        <x-admin.input label="Role (optional)" name="role" :value="$editing?->role" maxlength="120" help="For example, Yard manager." />
        <x-admin.input label="Short biography (optional)" name="bio" rows="5" :value="$editing?->bio" maxlength="600" help="Two or three sentences, shown on the author's page." />
        <x-admin.photo-field label="Photo (optional)" name="photo" :current="$editing?->photo" remove="remove_photo" help="JPG, PNG or WebP, up to 6 MB." />
        <x-admin.input label="Photo description" name="photo_alt" :value="$editing?->photo_alt" maxlength="180" help="Say who is in the photo, for people who cannot see it." />
        <x-admin.form-actions :label="$editing ? 'Save author' : 'Add author'" :cancel="$editing ? route('admin.post-authors.index') : null" />
      </form>
    </x-admin.section>
  </div>
</x-admin.layout>
