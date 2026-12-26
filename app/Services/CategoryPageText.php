<?php

namespace App\Services;

use App\Models\Category;

/**
 * Adds the approved page text to category pages.
 *
 * @phpstan-import-type Correction from AuditTextCorrections
 */
class CategoryPageText extends AuditTextCorrections
{
    /**
     * @var array<string, array{heading: string, introduction: string, show_comparison: bool, questions: list<array{question: string, answer: string}>}>
     */
    private const PAGES = [
        'sandstone' => [
            'heading' => 'Indian Sandstone Slabs, Tiles and Paving',
            'introduction' => "Indian sandstone gives warm, natural colour to walls, paths and carved details. Our range has {stone_count} stones, from Agra Red and Jodhpur Pink to Dholpur Beige and Fossil Mint.\n\nChoose the finish by where the stone will go. Honed stone suits indoor walls and floors. For wet areas, ask us for a textured finish and check its slip test before you order.",
            'show_comparison' => true,
            'questions' => [
                ['question' => 'How much fits in a 20 ft container?', 'answer' => '{container_quantity}.'],
                ['question' => 'Can I get a sample?', 'answer' => 'Yes. {samples}.'],
            ],
        ],
    ];

    /**
     * @return list<Correction>
     */
    public function find(): array
    {
        $this->unresolved = [];
        $found = [];

        foreach (self::PAGES as $slug => $page) {
            $category = Category::query()->where('slug', $slug)->first();
            if (! $category instanceof Category) {
                $this->unresolved[] = 'There is no category at /'.$slug;

                continue;
            }

            foreach ($page as $field => $new) {
                if ($category->{$field} == $new) {
                    continue;
                }
                $found[] = [
                    'model' => Category::class,
                    'id' => (int) $category->getKey(),
                    'field' => $field,
                    'label' => $this->label($category, $field),
                    'old' => $category->{$field},
                    'new' => $new,
                    'parts' => [['old' => $this->readable($category->{$field}), 'new' => $this->readable($new)]],
                ];
            }
        }

        return $found;
    }

    private function readable(mixed $value): string
    {
        return match (true) {
            blank($value) => '(empty)',
            is_bool($value) => $value ? 'yes' : 'no',
            is_array($value) => collect($value)->map(fn (array $entry): string => $entry['question'].' '.$entry['answer'])->implode(' | '),
            default => (string) $value,
        };
    }
}
