<?php

namespace App\Models;

use App\Support\TradeTermText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description', 'heading', 'introduction', 'show_comparison', 'questions', 'image', 'position'])]
class Category extends Model
{
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function sampleProfile(): HasOne
    {
        return $this->hasOne(CategorySampleProfile::class);
    }

    public function sizeGrades(): HasMany
    {
        return $this->hasMany(CategorySizeGrade::class);
    }

    /**
     * The words on a quote button, for example "Get a sandstone quote" or "Get a quote for stone chips".
     */
    public function quoteLabel(): string
    {
        $name = Str::lower($this->name);
        if (Str::endsWith($name, 's')) {
            return 'Get a quote for '.$name;
        }

        return 'Get '.(Str::startsWith($name, ['a', 'e', 'i', 'o', 'u']) ? 'an ' : 'a ').$name.' quote';
    }

    /**
     * The first paragraph of the introduction, or the short description.
     */
    public function catalogueSummary(int $stoneCount): string
    {
        return $this->introductionParagraphs($stoneCount)[0] ?? trim((string) $this->description);
    }

    /**
     * The introduction with the trade terms filled in. {stone_count} shows how many stones are on the page.
     *
     * @return list<string>
     */
    public function introductionParagraphs(int $stoneCount): array
    {
        $text = TradeTermText::fill(str_replace('{stone_count}', (string) $stoneCount, (string) $this->introduction));

        return array_values(array_filter(array_map(trim(...), preg_split('/\R{2,}/u', $text) ?: []), filled(...)));
    }

    /**
     * The buyer questions with the trade terms filled in.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function answeredQuestions(): array
    {
        return array_map(
            fn (array $entry): array => ['question' => $entry['question'], 'answer' => TradeTermText::fill($entry['answer'])],
            $this->questions ?? [],
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_comparison' => 'boolean',
            'questions' => 'array',
        ];
    }

    public function searchDescription(): string
    {
        $summary = trim((string) $this->description);
        if ($summary !== '') {
            return $summary;
        }

        return 'Browse the '.$this->name.' collection from Royal Indian Stones.';
    }
}
