<?php

namespace App\Services;

use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Support\JournalDestination;
use App\Support\ServedUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Fills the parts of the blog page. Every story goes into one part only.
 */
final class JournalLanding
{
    public const EDIT_SIZE = 3;

    public const CLOSER_SIZE = 2;

    public const SHOP_SIZE = 4;

    public const SHOP_LIMIT = 8;

    public function __construct(private ServedUpload $uploads) {}

    /**
     * @return array{
     *     cover: array<string, string>,
     *     edit: Collection<int, Post>,
     *     editCopy: array{kicker: string, heading: string},
     *     shop: array{kicker: string, heading: string, button: string, products: Collection<int, Product>}|null,
     *     people: array<string, string>|null,
     *     closer: array{kicker: string, heading: string, topic: PostCategory, stories: Collection<int, Post>}|null,
     *     shown: list<int>
     * }
     */
    public function build(JournalSetting $settings): array
    {
        $peopleStory = $this->peopleStory($settings);
        $edit = $this->edit($settings);
        $shown = [...$edit->modelKeys(), ...($peopleStory ? [$peopleStory->id] : [])];
        $closer = $this->closer($settings, $shown);

        return [
            'cover' => $this->cover($settings),
            'edit' => $edit,
            'editCopy' => ['kicker' => $settings->text('edit_kicker'), 'heading' => $settings->text('edit_heading')],
            'shop' => $this->shop($settings),
            'people' => $this->people($settings, $peopleStory),
            'closer' => $closer,
            'shown' => [...$shown, ...($closer ? $closer['stories']->modelKeys() : [])],
        ];
    }

    /**
     * The three stories of The Edit: first the ones staff chose, then the newest.
     *
     * @return Collection<int, Post>
     */
    public function edit(JournalSetting $settings): Collection
    {
        $reserved = array_filter([$this->peopleStory($settings)?->id]);
        $chosen = array_values(array_diff($settings->idList('edit_post_ids'), $reserved));
        $found = $chosen === [] ? new Collection : Post::query()->forCards()->whereKey($chosen)->get()->keyBy('id');
        $edit = new Collection;
        foreach ($chosen as $id) {
            if ($edit->count() < self::EDIT_SIZE && $found->has($id)) {
                $edit->push($found->get($id));
            }
        }

        $missing = self::EDIT_SIZE - $edit->count();

        return $missing < 1 ? $edit : $edit->concat(
            Post::query()->forCards()->whereKeyNot([...$edit->modelKeys(), ...$reserved])->limit($missing)->get(),
        );
    }

    /**
     * Products a visitor can open: the ones staff chose, otherwise the newest.
     *
     * @return array{kicker: string, heading: string, button: string, products: Collection<int, Product>}|null
     */
    public function shop(JournalSetting $settings): ?array
    {
        if (! $settings->shop_enabled) {
            return null;
        }

        $chosen = array_slice($settings->idList('shop_product_ids'), 0, self::SHOP_LIMIT);
        $products = $chosen === []
            ? new Collection
            : Product::query()->published()->with(['category', 'images'])->whereKey($chosen)->get()
                ->sortBy(fn (Product $product): int => (int) array_search($product->id, $chosen, true))->values();
        if ($products->isEmpty()) {
            $products = Product::query()->published()->with(['category', 'images'])
                ->whereHas('images')
                ->orderByDesc('created_at')->orderByDesc('id')
                ->limit(self::SHOP_SIZE)->get();
        }

        return $products->isEmpty() ? null : [
            'kicker' => $settings->text('shop_kicker'),
            'heading' => $settings->text('shop_heading'),
            'button' => $settings->text('shop_button'),
            'products' => $products,
        ];
    }

    /**
     * @return array{image: string, alt: string, caption: string, eyebrow: string, lead: string, emphasis: string, introduction: string, button: string}
     */
    private function cover(JournalSetting $settings): array
    {
        $custom = $this->uploads->existing($settings->cover_image);

        return [
            'image' => $custom ?? JournalSetting::COVER_IMAGE,
            'alt' => $custom === null ? JournalSetting::standard()['cover_image_alt'] : trim((string) $settings->cover_image_alt),
            'caption' => $settings->text('caption'),
            'eyebrow' => $settings->text('eyebrow'),
            'lead' => $settings->text('heading_lead'),
            'emphasis' => $settings->text('heading_emphasis'),
            'introduction' => $settings->text('introduction'),
            'button' => $settings->text('cover_button'),
        ];
    }

    private function peopleStory(JournalSetting $settings): ?Post
    {
        $id = (int) $settings->maker_post_id;

        return $settings->maker_enabled && $id > 0 ? Post::query()->forCards()->find($id) : null;
    }

    /**
     * Lines staff left empty come from the linked story, or from the standard wording.
     *
     * @return array{eyebrow: string, heading: string, body: string, label: string, url: string, image: string, alt: string}|null
     */
    private function people(JournalSetting $settings, ?Post $story): ?array
    {
        if (! $settings->maker_enabled) {
            return null;
        }

        $custom = $this->uploads->existing($settings->maker_image);
        $line = fn (string $field, ?string $fromStory): string => trim((string) $settings->{$field}) === '' && filled($fromStory)
            ? (string) $fromStory
            : $settings->text($field);
        $path = JournalDestination::normalize((string) $settings->maker_path);

        return [
            'eyebrow' => $settings->text('maker_eyebrow'),
            'heading' => $line('maker_heading', $story?->title),
            'body' => $line('maker_body', $story?->cardExcerpt()),
            'label' => $line('maker_label', $story ? 'Read the story' : null),
            'url' => $story?->url() ?? url($path !== null && JournalDestination::exists($path) ? $path : '/aboutus'),
            'image' => $custom ?? $story?->coverPath() ?? JournalSetting::PEOPLE_IMAGE,
            'alt' => match (true) {
                $custom !== null => trim((string) $settings->maker_image_alt),
                $story?->coverPath() !== null => $story->coverAlt(),
                default => JournalSetting::standard()['maker_image_alt'],
            },
        ];
    }

    /**
     * @param  list<int>  $shown
     * @return array{kicker: string, heading: string, topic: PostCategory, stories: Collection<int, Post>}|null
     */
    private function closer(JournalSetting $settings, array $shown): ?array
    {
        $topic = $settings->closer_enabled && $settings->closer_category_id
            ? PostCategory::query()->active()->find($settings->closer_category_id)
            : null;
        if (! $topic instanceof PostCategory) {
            return null;
        }

        $stories = Post::query()->forCards()->inTopic($topic)
            ->when($shown !== [], fn (Builder $query) => $query->whereKeyNot($shown))
            ->limit(self::CLOSER_SIZE)->get();

        return $stories->isEmpty() ? null : [
            'kicker' => $settings->text('closer_kicker'),
            'heading' => trim((string) $settings->closer_heading) ?: $topic->name,
            'topic' => $topic,
            'stories' => $stories,
        ];
    }
}
