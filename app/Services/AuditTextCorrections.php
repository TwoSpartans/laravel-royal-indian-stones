<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Faq;
use App\Models\JournalMedia;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostDraft;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpec;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Finds and corrects the wrong words from the audit of 25 December 2026. Addresses and file names are never changed.
 *
 * @phpstan-type Correction array{model: class-string<Model>, id: int, field: string, label: string, old: mixed, new: mixed, parts: list<array{old: string, new: string}>}
 */
class AuditTextCorrections
{
    /**
     * @var array<class-string<Model>, list<string>>
     */
    private const SPELLING_FIELDS = [
        Product::class => ['name', 'color', 'summary', 'detail', 'application', 'meta_title', 'meta_description'],
        ProductSpec::class => ['value'],
        ProductImage::class => ['alt'],
        Category::class => ['name', 'description'],
        Project::class => ['title', 'alt', 'caption'],
        Page::class => ['title', 'meta_description', 'body'],
        Post::class => ['title', 'summary', 'meta_title', 'meta_description', 'body', 'featured_image_alt', 'body_document'],
        PostDraft::class => ['title', 'excerpt', 'meta_title', 'meta_description', 'featured_image_alt', 'document'],
        JournalMedia::class => ['alt'],
    ];

    /**
     * What each photo shows, checked by looking at it.
     *
     * @var array<string, string>
     */
    private const PHOTO_DESCRIPTIONS = [
        'photo-gkk0pgif' => 'Large red stone fort on a hill, seen from below',
        'photo-h5ie6gee' => 'Red stone cladding on the corner of a building, with two wall lanterns',
        'photo-sb0cakd4' => 'Carved cabinet with pierced floral doors in a sunlit room',
    ];

    /**
     * Addresses and file names inside text, which must keep their spelling.
     */
    private const ADDRESS = '(?:\b(?:src|srcset|href|poster|data-[\w-]+)\s*=\s*(?:"[^"]*"|\'[^\']*\')|(?:https?:\/\/|www\.|\/?assets\/|\/?storage\/)[^\s"\'<>]*)(*SKIP)(*F)|';

    /**
     * Text whose photo is unknown, for a person to correct.
     *
     * @var list<string>
     */
    protected array $unresolved = [];

    /**
     * @return list<Correction>
     */
    public function find(): array
    {
        $this->unresolved = [];
        $found = [];

        foreach (self::SPELLING_FIELDS as $model => $fields) {
            $query = $model::query()->orderBy('id');
            foreach ($query->lazyById(100) as $record) {
                foreach ($fields as $field) {
                    $correction = $this->correct($record, $field, $this->rulesFor($record, $field));
                    if ($correction !== null) {
                        $found[] = $correction;
                    }
                }
            }
        }

        foreach (Faq::query()->orderBy('position')->get() as $faq) {
            $correction = $this->correct($faq, 'answer', $this->faqRules());
            if ($correction !== null) {
                $found[] = $correction;
            }
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    public function unresolved(): array
    {
        return $this->unresolved;
    }

    /**
     * @param  list<Correction>  $corrections
     */
    public function apply(array $corrections): void
    {
        $this->write($corrections, 'new');
    }

    /**
     * Put the old text back. A field that somebody changed after the correction is left alone.
     *
     * @param  list<Correction>  $corrections
     * @return list<string> Labels of the fields that were left alone.
     */
    public function restore(array $corrections): array
    {
        $safe = [];
        $skipped = [];
        foreach ($corrections as $correction) {
            $record = $this->query($correction['model'])->find($correction['id']);
            if ($record instanceof Model && $record->{$correction['field']} == $correction['new']) {
                $safe[] = $correction;

                continue;
            }
            $skipped[] = $correction['label'];
        }
        $this->write($safe, 'old');

        return $skipped;
    }

    /**
     * @param  list<Correction>  $corrections
     */
    private function write(array $corrections, string $side): void
    {
        DB::transaction(function () use ($corrections, $side): void {
            foreach (collect($corrections)->groupBy(fn (array $correction): string => $correction['model'].'#'.$correction['id']) as $group) {
                $record = $this->query($group[0]['model'])->findOrFail($group[0]['id']);
                foreach ($group as $correction) {
                    $record->{$correction['field']} = $correction[$side];
                }
                if ($record instanceof Post) {
                    $record->lock_version = (int) $record->lock_version + 1;
                }
                $record->save();
                if ($record instanceof PostDraft) {
                    $record->post()->increment('lock_version');
                }
            }
        });

        if (collect($corrections)->contains(fn (array $correction): bool => in_array($correction['model'], [Product::class, ProductImage::class], true))) {
            CatalogueIndex::write();
        }
    }

    /**
     * @param  class-string<Model>  $model
     * @return Builder<Model>
     */
    private function query(string $model): Builder
    {
        abort_unless($model === Faq::class || array_key_exists($model, self::SPELLING_FIELDS), 422, 'Unknown record type.');

        return $model::query();
    }

    /**
     * @param  array<string, string>  $rules
     * @return Correction|null
     */
    protected function correct(Model $record, string $field, array $rules): ?array
    {
        $old = $record->{$field};
        $label = $this->label($record, $field);
        $parts = [];

        if (is_array($old)) {
            $new = $this->correctDocument($old, $rules, $parts, $label);
        } elseif (is_string($old) && $old !== '') {
            $new = in_array($field, ['featured_image_alt', 'alt'], true)
                ? $this->correctDescription($old, (string) ($record->image ?? $record->path ?? ''), $rules, $parts, $label)
                : $this->correctText($old, $rules, $parts);
        } else {
            return null;
        }

        if ($parts === []) {
            return null;
        }

        return ['model' => $record::class, 'id' => (int) $record->getKey(), 'field' => $field, 'label' => $label, 'old' => $old, 'new' => $new, 'parts' => $parts];
    }

    /**
     * @param  array<mixed>  $node
     * @param  array<string, string>  $rules
     * @param  list<array{old: string, new: string}>  $parts
     * @return array<mixed>
     */
    private function correctDocument(array $node, array $rules, array &$parts, string $label): array
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->correctDocument($value, $rules, $parts, $label);
            } elseif ($key === 'alt' && is_string($value) && $value !== '') {
                $path = (string) JournalMedia::query()->whereKey($node['mediaId'] ?? null)->value('path');
                $node[$key] = $this->correctDescription($value, $path, $rules, $parts, $label);
            } elseif (is_string($value) && preg_match('/^[a-z0-9_\-.:\/#?=&%]*$/', $value) !== 1 && $key !== 'href') {
                $node[$key] = $this->correctText(str_replace('&#039;', "'", $value), $rules, $parts, $value);
            }
        }

        return $node;
    }

    /**
     * @param  array<string, string>  $rules
     * @param  list<array{old: string, new: string}>  $parts
     */
    private function correctDescription(string $value, string $path, array $rules, array &$parts, string $label): string
    {
        if (preg_match('/^asd[asdf]*$/i', trim($value)) === 1 || str_contains($value, 'Use this if both')) {
            foreach (self::PHOTO_DESCRIPTIONS as $photo => $description) {
                if (str_contains($path, $photo)) {
                    $parts[] = ['old' => $value, 'new' => $description];

                    return $description;
                }
            }
            $this->unresolved[] = $label.': "'.$value.'"';

            return $value;
        }

        return $this->correctText(str_replace('&#039;', "'", $value), $rules, $parts, $value);
    }

    /**
     * @param  array<string, string>  $rules
     * @param  list<array{old: string, new: string}>  $parts
     */
    private function correctText(string $value, array $rules, array &$parts, ?string $stored = null): string
    {
        if ($stored !== null && $stored !== $value) {
            $parts[] = ['old' => $stored, 'new' => $value];
        }

        foreach ($rules as $pattern => $replacement) {
            $value = (string) preg_replace_callback(
                '/'.self::ADDRESS.$pattern.'/iu',
                function (array $match) use ($pattern, $replacement, $value, &$parts): string {
                    [$text, $offset] = $match[0];
                    $new = $this->matchCase($text, (string) preg_replace('/'.$pattern.'/iu', $replacement, $text));
                    $before = mb_substr(mb_strcut($value, 0, $offset), -40);
                    $after = mb_substr(mb_strcut($value, $offset + strlen($text)), 0, 40);
                    $parts[] = ['old' => $this->oneLine($before.$text.$after), 'new' => $this->oneLine($before.$new.$after)];

                    return $new;
                },
                $value,
                flags: PREG_OFFSET_CAPTURE,
            );
        }

        return $value;
    }

    /**
     * Keep the capitals of a corrected spelling. A replacement that starts with another letter is used as written.
     */
    private function matchCase(string $old, string $new): string
    {
        if (mb_strtolower(mb_substr($old, 0, 1)) !== mb_strtolower(mb_substr($new, 0, 1))) {
            return $new;
        }
        if (preg_match('/\p{Ll}/u', $old) !== 1) {
            return mb_strtoupper($new);
        }

        return preg_match('/^\p{Lu}/u', $old) === 1 ? mb_strtoupper(mb_substr($new, 0, 1)).mb_substr($new, 1) : $new;
    }

    private function oneLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @return array<string, string>
     */
    private function rulesFor(Model $record, string $field): array
    {
        $rules = [
            '\bautomn\b' => 'autumn',
            '\bporphery\b' => 'porphyry',
        ];

        if ($record instanceof Post || $record instanceof PostDraft) {
            $rules += ['\bavailibility\b' => 'availability', '\bjail(\s+)screen' => 'jali$1screen'];
        }
        if ($record instanceof Page && $record->slug === 'quality-control') {
            $rules += ['\bproduct improvement and(\s+)certification jobs\b' => 'product improvement$1jobs'];
        }
        if ($record instanceof Page && $record->slug === 'aboutus') {
            $rules += ["\\bIndia['’]s\\s+(?:largest\\s+)?(?:professional\\s+)?certified\\s+manufacturer,\\s+exporter\\b" => 'a registered Indian exporter, manufacturer'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function faqRules(): array
    {
        return [
            '\b27(\s+)ft\b' => '20$1ft',
            '\bwhich(\s+)so(\s+)ever\b' => 'whichever',
            '\bperforma(\s+)invoice\b' => 'proforma$1invoice',
            '\bagaint\b' => 'against',
            '\ball(\s+)products(\s+)dispatches\b' => 'all$1products$2dispatched',
            '\bcompany(\s+)detail(\s+)to(\s+)for\b' => 'company$1details$3for',
        ];
    }

    protected function label(Model $record, string $field): string
    {
        $name = match (true) {
            $record instanceof ProductSpec => $record->product?->slug.' '.$record->label,
            $record instanceof ProductImage => $record->product?->slug,
            $record instanceof PostDraft => $record->post?->slug,
            $record instanceof Faq => $record->question,
            default => $record->slug ?? $record->title ?? '',
        };

        return trim(class_basename($record).' #'.$record->getKey().' '.$name).' — '.$field;
    }
}
