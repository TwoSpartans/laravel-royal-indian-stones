<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveJournalPageRequest;
use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Services\JournalIndex;
use App\Support\ResponsivePicture;
use App\Support\ServedUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JournalSettingController extends Controller
{
    private const SEARCH_RESULTS = 24;

    public function __construct(private ResponsivePicture $pictures, private ServedUpload $uploads) {}

    public function edit(): View
    {
        $settings = JournalSetting::current();
        $story = old('maker_story', $settings->maker_post_id);

        return view('admin.journal.edit', [
            'settings' => $settings,
            'standard' => JournalSetting::standard(),
            'editPosts' => $this->chosenStories(old('edit_posts', $settings->idList('edit_post_ids'))),
            'makerStory' => $this->chosenStories(array_filter([$story])),
            'shopProducts' => $this->chosenProducts(old('shop_products', $settings->idList('shop_product_ids'))),
            'closerTopics' => $this->closerTopics($settings),
            'hasStories' => Post::query()->published()->exists(),
        ]);
    }

    public function update(SaveJournalPageRequest $request): JsonResponse|RedirectResponse
    {
        $settings = SaveJournalPageRequest::apply(JournalSetting::current(), $request->validated());
        $replaced = [];
        foreach (['cover' => 'cover_image', 'maker_photo' => 'maker_image'] as $upload => $column) {
            $previous = $settings->{$column};
            $photo = $request->file($upload);
            if ($photo instanceof UploadedFile) {
                $settings->{$column} = $this->storePhoto($photo, $upload === 'cover' ? 'cover' : 'people');
            } elseif ($request->boolean('remove_'.$upload)) {
                $settings->{$column} = null;
            }
            if ($previous !== $settings->{$column}) {
                $replaced[] = $previous;
            }
        }
        $settings->save();
        array_walk($replaced, $this->deleteManaged(...));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Blog page saved.',
                'photos' => [
                    'cover' => ['url' => asset($settings->cover_image ?: JournalSetting::COVER_IMAGE), 'own' => filled($settings->cover_image)],
                    'maker_photo' => ['url' => asset($settings->maker_image ?: JournalSetting::PEOPLE_IMAGE), 'own' => filled($settings->maker_image)],
                ],
            ]);
        }

        return redirect()->route('admin.journal.edit')->with('status', 'Blog page saved.');
    }

    /**
     * The blog page with the choices in the form. Nothing is saved, and a wrong
     * value is left out until staff correct it.
     */
    public function preview(Request $request, JournalIndex $journal): Response
    {
        $settings = clone JournalSetting::current();
        if ($request->isMethod('post')) {
            $rules = SaveJournalPageRequest::createFrom($request)->rules();
            $validator = Validator::make($request->except(['cover', 'maker_photo']), $rules);
            $settings = SaveJournalPageRequest::apply($settings, $validator->valid());
            foreach (['cover' => 'cover_image', 'maker_photo' => 'maker_image'] as $upload => $column) {
                if ($request->boolean('remove_'.$upload)) {
                    $settings->{$column} = null;
                }
            }
        }

        return response($journal->preview($settings))
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function stories(Request $request): JsonResponse
    {
        $like = $this->searchPattern($request);
        $stories = Post::query()->forCards()
            ->when($like !== null, fn (Builder $query) => $query->whereRaw("title like ? escape '!'", [$like]))
            ->limit(self::SEARCH_RESULTS)->get();

        return response()->json(['data' => $stories->map($this->storyItem(...))->values()]);
    }

    public function products(Request $request): JsonResponse
    {
        $like = $this->searchPattern($request);
        $products = Product::query()->published()->with(['category', 'images'])
            ->when($like !== null, fn (Builder $query) => $query->whereRaw("name like ? escape '!'", [$like]))
            ->orderBy('name')
            ->limit(self::SEARCH_RESULTS)->get();

        return response()->json(['data' => $products->map($this->productItem(...))->values()]);
    }

    /**
     * The topics visitors can see, and the saved one while it is waiting for a story.
     *
     * @return Collection<int, string>
     */
    private function closerTopics(JournalSetting $settings): Collection
    {
        $topics = PostCategory::query()->listed()->pluck('name', 'id');
        $saved = $settings->closerCategory;
        if ($saved instanceof PostCategory && $saved->is_active && ! $topics->has($saved->id)) {
            $topics->put($saved->id, $saved->name.' (no story yet)');
        }

        return $topics;
    }

    private function searchPattern(Request $request): ?string
    {
        $search = Str::limit(trim($request->string('q')->toString()), 100, '');

        return $search === '' ? null : '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
    }

    /**
     * The chosen stories visitors can still open, in the chosen order.
     *
     * @return list<array{id: int, title: string, detail: string, image: string|null}>
     */
    private function chosenStories(mixed $ids): array
    {
        $ids = array_map(intval(...), array_filter((array) $ids, 'is_numeric'));
        $stories = Post::query()->forCards()->whereKey($ids)->get()->keyBy('id');

        return array_values(array_map($this->storyItem(...), array_filter(array_map($stories->get(...), array_unique($ids)))));
    }

    /**
     * @return list<array{id: int, title: string, detail: string, image: string|null}>
     */
    private function chosenProducts(mixed $ids): array
    {
        $ids = array_map(intval(...), array_filter((array) $ids, 'is_numeric'));
        $products = Product::query()->published()->with(['category', 'images'])->whereKey($ids)->get()->keyBy('id');

        return array_values(array_map($this->productItem(...), array_filter(array_map($products->get(...), array_unique($ids)))));
    }

    /**
     * @return array{id: int, title: string, detail: string, image: string|null}
     */
    private function storyItem(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'detail' => implode(' · ', array_filter([$post->postCategory?->name ?? 'No topic', $post->published_on?->format('j M Y')])),
            'image' => $this->thumbnail($post->coverPath()),
        ];
    }

    /**
     * @return array{id: int, title: string, detail: string, image: string|null}
     */
    private function productItem(Product $product): array
    {
        return [
            'id' => $product->id,
            'title' => $product->name,
            'detail' => (string) $product->category?->name,
            'image' => $this->thumbnail($product->images->first()?->path),
        ];
    }

    /**
     * The smallest prepared size of a photo.
     */
    private function thumbnail(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        $sources = $this->pictures->sources($path);

        return $sources['webp'] !== null ? Str::before($sources['webp'], ' ') : $sources['fallback'];
    }

    private function storePhoto(UploadedFile $photo, string $name): string
    {
        $extension = strtolower((string) ($photo->guessExtension() ?: $photo->getClientOriginalExtension()));
        $filename = $name.'-'.Str::lower(Str::random(8)).'.'.($extension === 'jpeg' ? 'jpg' : $extension);
        $path = $this->uploads->store($photo, 'journal/page', $filename);
        $this->pictures->ensure($path);

        return $path;
    }

    private function deleteManaged(?string $path): void
    {
        $path = str_replace('\\', '/', (string) $path);
        if (str_starts_with($path, 'storage/journal/page/') || str_starts_with($path, 'assets/img/journal/page/')) {
            $this->uploads->delete($path);
        }
    }
}
