<?php

namespace App\Services\RichContent;

use App\Models\JournalMedia;
use App\Models\Post;
use App\Models\Product;
use App\Services\BlogStudio\ArticleExcerpt;
use Illuminate\Support\Str;

class QualityChecker
{
    /**
     * @param  array<string, mixed>  $document
     * @return array{ready: int, attention: int, blocked: int, items: list<array<string, mixed>>}
     */
    public function check(Post $post, array $document): array
    {
        $items = [];
        $this->documentChecks($post, $document, $items);
        $this->blockChecks($document, $items);

        $ready = 0;
        $attention = 0;
        $blocked = 0;
        foreach ($items as $item) {
            match ($item['state']) {
                'blocked' => $blocked++,
                'attention' => $attention++,
                default => $ready++,
            };
        }

        return compact('ready', 'attention', 'blocked', 'items');
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $document
     */
    private function documentChecks(Post $post, array $document, array &$items): void
    {
        $title = trim((string) $post->title);
        $untitled = $title === '' || Str::lower($title) === 'untitled article';
        $items[] = $this->item('title', $untitled ? 'blocked' : 'ready', 'SEO', 'Title', $untitled ? 'Replace the placeholder title before publishing.' : 'The article title is set and will be the only H1.', 'title');

        $excerptProblem = ArticleExcerpt::publishProblem($post->summary);
        $items[] = $this->item('excerpt', $excerptProblem !== null ? 'blocked' : 'ready', 'SEO', 'Excerpt', $excerptProblem ?? 'The excerpt is ready for listings and search snippets.', 'excerpt');

        $hasBody = $this->hasVisibleContent($document);
        $items[] = $this->item('body', $hasBody ? 'ready' : 'blocked', 'Publish', 'Article body', $hasBody ? 'The article has body content.' : 'Write at least one paragraph or add a block before publishing.', null);

        $headingLevels = [];
        foreach ((array) ($document['content'] ?? []) as $node) {
            if (is_array($node) && ($node['type'] ?? '') === 'heading') {
                $headingLevels[] = (int) data_get($node, 'attrs.level', 2);
            }
        }
        $hierarchyState = 'ready';
        $hierarchyExplanation = 'Body headings stay at H2 and H3.';
        if (in_array(1, $headingLevels, true)) {
            $hierarchyState = 'blocked';
            $hierarchyExplanation = 'The article title is the only H1. Change body headings to H2 or H3.';
        } elseif ($headingLevels !== [] && $headingLevels[0] === 3) {
            $hierarchyState = 'attention';
            $hierarchyExplanation = 'Start the body with an H2 before using H3.';
        }
        $items[] = $this->item('headings', $hierarchyState, 'Content', 'Heading hierarchy', $hierarchyExplanation, 'headings');

        $alt = trim((string) $post->featured_image_alt);
        if (filled($post->image)) {
            $items[] = $this->item(
                'featured-alt',
                $alt !== '' ? 'ready' : 'blocked',
                'Accessibility',
                'Featured image',
                $alt === '' ? 'Describe the featured photograph. It is part of the story, not decoration.' : 'The featured photograph has alt text.',
                'featured',
            );
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $document
     */
    private function blockChecks(array $document, array &$items): void
    {
        $content = is_array($document['content'] ?? null) ? $document['content'] : [];
        $mediaIds = [];
        $productIds = [];
        foreach ($content as $node) {
            if (! is_array($node)) {
                continue;
            }
            $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];
            if (in_array($node['type'] ?? '', ['image', 'splitSection'], true) && isset($attrs['mediaId'])) {
                $mediaIds[] = (int) $attrs['mediaId'];
            }
            if (($node['type'] ?? '') === 'productSpotlight' && isset($attrs['productId'])) {
                $productIds[] = (int) $attrs['productId'];
            }
            foreach ((array) ($attrs['mediaIds'] ?? []) as $id) {
                $mediaIds[] = (int) $id;
            }
            foreach ((array) data_get($attrs, 'items', []) as $item) {
                if (is_array($item) && isset($item['mediaId'])) {
                    $mediaIds[] = (int) $item['mediaId'];
                }
            }
        }
        $media = JournalMedia::query()->whereIn('id', array_filter($mediaIds))->get()->keyBy('id');
        $products = Product::query()->published()->whereIn('id', array_filter($productIds))->get()->keyBy('id');

        foreach ($content as $index => $node) {
            if (! is_array($node)) {
                continue;
            }
            $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];
            $blockId = (string) ($attrs['blockId'] ?? $index);
            match ($node['type'] ?? '') {
                'image' => $this->imageCheck($items, $index, $blockId, $attrs, $media),
                'splitSection' => $this->splitCheck($items, $index, $blockId, $attrs, $media),
                'gallery' => $this->galleryCheck($items, $index, $blockId, $attrs, $media),
                'productSpotlight' => $this->productCheck($items, $index, $blockId, $attrs, $products),
                'workshopStory' => $this->workshopCheck($items, $index, $blockId, $attrs, $media),
                'cta' => $this->ctaCheck($items, $index, $blockId, $attrs),
                'table' => $this->tableCheck($items, $index, $blockId, $attrs),
                'video' => $this->videoCheck($items, $index, $blockId, $attrs),
                'list', 'quote' => $this->wordsCheck($items, $index, $blockId, $node),
                default => null,
            };
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attrs
     */
    private function imageCheck(array &$items, int $index, string $blockId, array $attrs, mixed $media): void
    {
        $id = (int) ($attrs['mediaId'] ?? 0);
        $decorative = (bool) ($attrs['decorative'] ?? false);
        $alt = trim((string) ($attrs['alt'] ?? ''));
        $state = 'ready';
        $explanation = 'The photograph has alt text.';
        if ($id < 1 || ! $media->has($id)) {
            $state = 'blocked';
            $explanation = 'Choose a photograph from the library. A typed web address is not stored.';
        } elseif (! $decorative && $alt === '') {
            $state = 'blocked';
            $explanation = 'Describe this photograph, or mark it decorative.';
        }
        $items[] = $this->item('image-'.$blockId, $state, 'Media', 'Image', $explanation, $blockId, $index);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attrs
     */
    private function splitCheck(array &$items, int $index, string $blockId, array $attrs, mixed $media): void
    {
        $id = (int) ($attrs['mediaId'] ?? 0);
        $decorative = (bool) ($attrs['decorative'] ?? false);
        $alt = trim((string) ($attrs['alt'] ?? ''));
        $heading = trim((string) ($attrs['heading'] ?? ''));
        $body = trim((string) ($attrs['body'] ?? ''));
        $state = 'ready';
        $explanation = 'The text and photograph are ready.';
        if ($id < 1 || ! $media->has($id)) {
            $state = 'blocked';
            $explanation = 'Choose a photograph from the library. A typed web address is not stored.';
        } elseif (! $decorative && $alt === '') {
            $state = 'blocked';
            $explanation = 'Describe this photograph, or mark it decorative.';
        } elseif ($heading === '' && $body === '') {
            $state = 'attention';
            $explanation = 'Add a heading or a paragraph beside the photograph.';
        }
        $items[] = $this->item('split-'.$blockId, $state, 'Media', 'Text and image', $explanation, $blockId, $index);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attrs
     */
    private function galleryCheck(array &$items, int $index, string $blockId, array $attrs, mixed $media): void
    {
        $photos = is_array($attrs['items'] ?? null) ? $attrs['items'] : [];
        $heading = trim((string) ($attrs['heading'] ?? ''));
        $state = 'ready';
        $explanation = 'The gallery photographs are described.';
        if ($photos === []) {
            $state = 'blocked';
            $explanation = 'Add at least one photograph to the gallery.';
        } else {
            foreach ($photos as $photo) {
                if (! is_array($photo)) {
                    continue;
                }
                $id = (int) ($photo['mediaId'] ?? 0);
                $alt = trim((string) ($photo['alt'] ?? ''));
                $name = trim((string) ($photo['caption'] ?? ''));
                $described = (bool) ($photo['decorative'] ?? false) || $alt !== '' || $name !== '';
                if ($id < 1 || ! $media->has($id) || ! $described) {
                    $state = 'blocked';
                    $explanation = 'Every gallery photograph needs a library image and a name or alt text.';
                    break;
                }
            }
            if ($state === 'ready' && $heading === '') {
                $state = 'attention';
                $explanation = 'Add a heading for the gallery.';
            }
        }
        $items[] = $this->item('gallery-'.$blockId, $state, 'Media', 'Gallery', $explanation, $blockId, $index);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attrs
     */
    private function productCheck(array &$items, int $index, string $blockId, array $attrs, mixed $products): void
    {
        $id = (int) ($attrs['productId'] ?? 0);
        $found = $id > 0 && $products->has($id);
        $items[] = $this->item(
            'product-'.$blockId,
            $found ? 'ready' : 'blocked',
            'Product references',
            'Product spotlight',
            $found ? 'The stone is resolved from the catalogue when the page is read.' : 'Choose a published stone. The article does not store a copied name.',
            $blockId,
            $index,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attrs
     */
    private function workshopCheck(array &$items, int $index, string $blockId, array $attrs, mixed $media): void
    {
        $body = trim((string) ($attrs['body'] ?? ''));
        $photos = array_filter((array) ($attrs['mediaIds'] ?? []));
        $missingPhoto = $body !== '' && $photos === [];
        $broken = false;
        foreach ($photos as $id) {
            if (! $media->has((int) $id)) {
                $broken = true;
            }
        }
        $state = $broken ? 'blocked' : ($missingPhoto ? 'attention' : 'ready');
        $explanation = match (true) {
            $broken => 'A quarry photograph could not be found.',
            $missingPhoto => 'The quarry note has words but no photograph yet.',
            default => 'The quarry story is ready.',
        };
        $items[] = $this->item('workshop-'.$blockId, $state, 'Media', 'Quarry story', $explanation, $blockId, $index);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attrs
     */
    private function ctaCheck(array &$items, int $index, string $blockId, array $attrs): void
    {
        $label = trim((string) ($attrs['buttonText'] ?? ''));
        $url = trim((string) ($attrs['buttonUrl'] ?? ''));
        $blocked = $label !== '' && $url === '';
        $items[] = $this->item(
            'cta-'.$blockId,
            $blocked ? 'blocked' : 'ready',
            'Broken links',
            'Call to action',
            $blocked ? 'The button needs a site path or an http(s) address.' : 'The closing link is safe.',
            $blockId,
            $index,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attrs
     */
    private function tableCheck(array &$items, int $index, string $blockId, array $attrs): void
    {
        $rows = is_array($attrs['rows'] ?? null) ? $attrs['rows'] : [];
        $heading = trim((string) ($attrs['heading'] ?? ''));
        $complete = 0;
        $half = false;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));
            if ($label === '' && $value === '') {
                continue;
            }
            if ($label === '' || $value === '') {
                $half = true;

                continue;
            }
            $complete++;
        }
        $state = 'ready';
        $explanation = 'The table has a heading and a value for each key.';
        if ($complete === 0) {
            $state = 'blocked';
            $explanation = $half
                ? 'Each table row needs a key and a value.'
                : 'Add at least one key and value to the table.';
        } elseif ($half) {
            $state = 'attention';
            $explanation = 'Each table row needs a key and a value.';
        } elseif ($heading === '') {
            $state = 'attention';
            $explanation = 'Add a heading for the table.';
        }
        $items[] = $this->item('table-'.$blockId, $state, 'Content', 'Table', $explanation, $blockId, $index);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attrs
     */
    private function videoCheck(array &$items, int $index, string $blockId, array $attrs): void
    {
        $state = 'ready';
        $explanation = 'The video plays inside the article.';
        if (VideoAddress::player($attrs['url'] ?? null) === null) {
            $state = 'blocked';
            $explanation = 'Paste the address of a YouTube or Vimeo video.';
        } elseif (trim((string) ($attrs['title'] ?? '')) === '') {
            $state = 'attention';
            $explanation = 'Add a title, so people using a screen reader know what the video is.';
        }
        $items[] = $this->item('video-'.$blockId, $state, 'Media', 'Video', $explanation, $blockId, $index);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $node
     */
    private function wordsCheck(array &$items, int $index, string $blockId, array $node): void
    {
        if ($this->hasWords($node)) {
            return;
        }
        $name = ($node['type'] ?? '') === 'list' ? 'List' : 'Quote';
        $items[] = $this->item('words-'.$blockId, 'attention', 'Content', $name, 'This block is empty. Write in it, or delete it.', $blockId, $index);
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function hasWords(array $node): bool
    {
        if (trim((string) ($node['text'] ?? '')) !== '') {
            return true;
        }
        foreach ((array) ($node['content'] ?? []) as $child) {
            if (is_array($child) && $this->hasWords($child)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $document
     */
    public function hasVisibleContent(array $document): bool
    {
        foreach ((array) ($document['content'] ?? []) as $node) {
            if (! is_array($node)) {
                continue;
            }
            if (in_array($node['type'] ?? '', ['image', 'splitSection', 'productSpotlight', 'workshopStory', 'cta', 'gallery', 'video', 'table'], true) || $this->hasWords($node)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{id: string, state: string, section: string, title: string, explanation: string, target: string|null, blockIndex: int|null}
     */
    private function item(string $id, string $state, string $section, string $title, string $explanation, ?string $target, ?int $blockIndex = null): array
    {
        return [
            'id' => $id,
            'state' => $state,
            'section' => $section,
            'title' => $title,
            'explanation' => $explanation,
            'action' => $target,
            'target' => $target,
            'blockId' => $blockIndex !== null ? $target : null,
            'blockIndex' => $blockIndex,
        ];
    }
}
