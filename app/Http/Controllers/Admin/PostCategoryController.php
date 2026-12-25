<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PostCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostCategoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.post-categories.index', [
            'editing' => $request->filled('edit') ? PostCategory::query()->find($request->integer('edit')) : null,
            'categories' => PostCategory::query()->withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PostCategory::query()->create($this->validated($request, null));

        return redirect()->route('admin.post-categories.index')->with('status', 'Category saved.');
    }

    public function update(Request $request, PostCategory $postCategory): RedirectResponse
    {
        $postCategory->update($this->validated($request, $postCategory));

        return redirect()->route('admin.post-categories.index')->with('status', 'Category updated.');
    }

    public function destroy(PostCategory $postCategory): RedirectResponse
    {
        $postCategory->delete();

        return redirect()->route('admin.post-categories.index')->with('status', 'Category deleted.');
    }

    /**
     * @return array{name: string, slug: string}
     */
    private function validated(Request $request, ?PostCategory $current): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $slug = Str::slug($data['name']);
        if ($slug === '') {
            throw ValidationException::withMessages(['name' => 'Use at least one letter or number in the name.']);
        }
        if (PostCategory::query()->where('slug', $slug)->when($current, fn ($query) => $query->whereKeyNot($current->id))->exists()) {
            throw ValidationException::withMessages(['name' => 'A blog category with this name already exists.']);
        }

        return ['name' => $data['name'], 'slug' => $slug];
    }
}
