<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Compares the finishes typed into the page text of a stone with its finish list, and links the text to the list with {finishes}.
 *
 * Stones whose two lists differ are only reported, until somebody decides which list is right.
 *
 * @phpstan-import-type Correction from AuditTextCorrections
 */
class FinishLists extends AuditTextCorrections
{
    /**
     * A sentence such as "in finishes like Honed, Polished and Sawn." Edge finishes, and lists that go on to say what can be done, are left out.
     */
    private const SENTENCE = '((?<!\bedge\s)\bfinish[a-z]*,?\s+(?:like|such\s+as|including)\s+)((?:(?!\bcan\s+be\b)[^.{}])+?)((?:,?\s+to\s+suit\b[^.]*)?\.)';

    /**
     * Spellings of the same finish. A natural and a natural cleft surface are not the same, so they stay apart.
     *
     * @var array<string, string>
     */
    private const SPELLINGS = [
        '/^h*honed$/' => 'Honed',
        '/^(even\s+)?polish(ed)?$/' => 'Polished',
        '/^brushed$/' => 'Brushed',
        '/^bush[\s-]*hammer(ed)?$/' => 'Bush Hammered',
        '/^sand[\s-]*blast(ed)?$/' => 'Sandblast',
        '/^shot([\s-]*blast(ed)?)?$/' => 'Shotblast',
        '/^(hand\s+)?tumbled$/' => 'Tumbled',
        '/^leather(ed)?(\s+finish)?$/' => 'Leather',
        '/^(lepatora|lapatora|lapato|laputoro)$/' => 'Lepatora',
        '/^antique(\s+finish)?$/' => 'Antique',
        '/^natural(\s+look)?$/' => 'Natural',
        '/^natural\s+cleft(\s+surface)?$/' => 'Natural Cleft',
    ];

    public const USE_LIST = 'list';

    public const USE_TEXT = 'text';

    public const USE_BOTH = 'both';

    private ?string $category = null;

    private ?string $decision = null;

    /**
     * Limit the work to one category, and say which list is right where the two differ.
     */
    public function decide(?string $category, ?string $decision): self
    {
        $this->category = $category;
        $this->decision = $decision;

        return $this;
    }

    /**
     * @return list<Correction>
     */
    public function find(): array
    {
        $this->unresolved = [];
        $found = [];
        $conflicts = [];

        $stones = Product::query()->with('category')
            ->when($this->category, fn ($query, string $slug) => $query->whereRelation('category', 'slug', $slug))
            ->orderBy('id');
        foreach ($stones->lazyById(100) as $stone) {
            $difference = $this->difference($stone);
            if ($difference !== null && $this->decision === null) {
                $conflicts[$stone->category?->slug.': '.$this->describe($difference)][] = $stone->slug;

                continue;
            }

            if ($difference !== null && $difference['text'] !== [] && $this->decision !== self::USE_LIST) {
                $found[] = $this->newFinishes($stone);
            }
            foreach (['detail', 'application'] as $field) {
                $correction = $this->correct($stone, $field, [self::SENTENCE => '$1{finishes}$3']);
                if ($correction !== null) {
                    $found[] = $correction;
                }
            }
        }

        uasort($conflicts, fn (array $first, array $second): int => count($second) <=> count($first));
        foreach ($conflicts as $description => $slugs) {
            $this->unresolved[] = count($slugs).' in '.$description.' Stones: '.implode(', ', $slugs);
        }

        return $found;
    }

    /**
     * The finishes named in only one of the two places, or null when they agree or the text names none.
     *
     * @return array{list: list<string>, text: list<string>}|null
     */
    public function difference(Product $stone): ?array
    {
        $written = $this->writtenFinishes($stone);
        if ($written === []) {
            return null;
        }

        $listed = $this->listedFinishes($stone);
        $difference = [
            'list' => array_values(Arr::sort(array_diff($listed, $written))),
            'text' => array_values(Arr::sort(array_diff($written, $listed))),
        ];

        return $difference === ['list' => [], 'text' => []] ? null : $difference;
    }

    /**
     * @param  array{list: list<string>, text: list<string>}  $difference
     */
    public function describe(array $difference): string
    {
        return implode(' ', array_filter([
            $difference['list'] === [] ? null : 'Only in the finish list: '.implode(', ', $difference['list']).'.',
            $difference['text'] === [] ? null : 'Only in the page text: '.implode(', ', $difference['text']).'.',
        ]));
    }

    /**
     * @return list<string>
     */
    private function writtenFinishes(Product $stone): array
    {
        preg_match_all('/'.self::SENTENCE.'/iu', $stone->detail."\n\n".$stone->application, $matches);

        $names = [];
        foreach ($matches[2] as $list) {
            $names = [...$names, ...(preg_split('/\s*(?:,\s*and\s|,|\/|\band\b|\betc\b)\s*/iu', $list) ?: [])];
        }

        return $this->canonical($names);
    }

    /**
     * @return list<string>
     */
    private function listedFinishes(Product $stone): array
    {
        return $this->canonical($stone->finishes ?? []);
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function canonical(array $names): array
    {
        $finishes = [];
        foreach ($names as $name) {
            $name = Str::squish($name);
            if ($name === '') {
                continue;
            }
            $spelling = Arr::first(self::SPELLINGS, fn (string $finish, string $pattern): bool => preg_match($pattern, Str::lower($name)) === 1);
            $finishes[] = $spelling ?? Str::title($name);
        }

        return array_values(array_unique($finishes));
    }

    /**
     * @return Correction
     */
    private function newFinishes(Product $stone): array
    {
        $old = $stone->finishes ?? [];
        $written = $this->writtenFinishes($stone);
        $new = $this->decision === self::USE_TEXT
            ? $written
            : [...$old, ...array_diff($written, $this->listedFinishes($stone))];

        return [
            'model' => Product::class,
            'id' => (int) $stone->getKey(),
            'field' => 'finishes',
            'label' => $this->label($stone, 'finishes'),
            'old' => $old,
            'new' => array_values($new),
            'parts' => [['old' => implode(', ', $old), 'new' => implode(', ', $new)]],
        ];
    }
}
