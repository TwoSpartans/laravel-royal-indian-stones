<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PostAuthor;
use App\Support\ResponsivePicture;
use App\Support\ServedUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostAuthorController extends Controller
{
    public function __construct(
        private ServedUpload $uploads,
        private ResponsivePicture $pictures,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.post-authors.index', [
            'editing' => $request->filled('edit') ? PostAuthor::query()->find($request->integer('edit')) : null,
            'authors' => PostAuthor::query()->withCount('posts')->orderByDesc('is_company')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PostAuthor::query()->create($this->validated($request, null));

        return redirect()->route('admin.post-authors.index')->with('status', 'Author saved.');
    }

    public function update(Request $request, PostAuthor $postAuthor): RedirectResponse
    {
        $previous = $postAuthor->photo;
        $postAuthor->update($this->validated($request, $postAuthor));
        if ($previous !== $postAuthor->photo) {
            $this->deletePhoto($previous);
        }

        return redirect()->route('admin.post-authors.index')->with('status', 'Author updated.');
    }

    public function destroy(PostAuthor $postAuthor): RedirectResponse
    {
        if ($postAuthor->is_company) {
            return redirect()->route('admin.post-authors.index')->with('error', 'The company signs every story that has no other author, so it cannot be deleted.');
        }

        $photo = $postAuthor->photo;
        $postAuthor->posts()->update(['post_author_id' => PostAuthor::company()?->id]);
        $postAuthor->delete();
        $this->deletePhoto($photo);

        return redirect()->route('admin.post-authors.index')->with('status', 'Author deleted. Their stories are now signed by the company.');
    }

    /**
     * @return array<string, string|null>
     */
    private function validated(Request $request, ?PostAuthor $current): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:600'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'photo_alt' => ['nullable', 'string', 'max:180'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'photo.mimes' => 'Choose a JPG, PNG or WebP photo.',
            'photo.max' => 'The photo must be 6 MB or smaller.',
        ]);
        $slug = Str::slug($data['name']);
        if ($slug === '') {
            throw ValidationException::withMessages(['name' => 'Use at least one letter or number in the name.']);
        }
        if (PostAuthor::query()->where('slug', $slug)->when($current, fn ($query) => $query->whereKeyNot($current->id))->exists()) {
            throw ValidationException::withMessages(['name' => 'An author with this name already exists.']);
        }

        return [
            'name' => $data['name'],
            'slug' => $slug,
            'role' => $data['role'] ?? null,
            'bio' => $data['bio'] ?? null,
            'photo' => $this->photo($request, $current),
            'photo_alt' => $data['photo_alt'] ?? null,
        ];
    }

    private function photo(Request $request, ?PostAuthor $current): ?string
    {
        $file = $request->file('photo');
        if ($file instanceof UploadedFile) {
            $extension = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
            $path = $this->uploads->store($file, 'journal/authors', 'author-'.Str::lower(Str::random(8)).'.'.($extension === 'jpeg' ? 'jpg' : $extension));
            $this->pictures->ensure($path);

            return $path;
        }

        return $request->boolean('remove_photo') ? null : $current?->photo;
    }

    private function deletePhoto(?string $path): void
    {
        if ($path !== null && str_contains($path, 'journal/authors/')) {
            $this->uploads->delete($path);
        }
    }
}
