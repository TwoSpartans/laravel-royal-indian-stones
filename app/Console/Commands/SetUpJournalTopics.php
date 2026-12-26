<?php

namespace App\Console\Commands;

use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('journal:set-up-topics {--dry-run : List what would change without saving}')]
#[Description('Create the first blog topics and file the existing stories under them')]
class SetUpJournalTopics extends Command
{
    /** The topic shown in A Closer Look until staff choose another one. */
    private const CLOSER_TOPIC = 'marble';

    /**
     * @var array<string, array{name: string, description: string, stories: list<string>}>
     */
    private const TOPICS = [
        'stone-guides' => [
            'name' => 'Stone guides',
            'description' => 'What each Indian stone looks like and where people use it.',
            'stories' => [
                'blog-beauty-and-versatility-of-indian-limestone-240123',
                'blog-discovering-the-rich-heritage-and-timeless-beauty-of-indian-natural-stones-240126',
                'blog-endless-possibilities-of-natural-stone-240127',
                'blog-exploring-the-elegance-of-indian-travertine-240129',
                'blog-indian-black-basalt-240122',
                'blog-indian-quartzite-a-versatile-natural-stone-240130',
                'blog-indian-soapstone-the-natural-beauty-enriching-handcrafted-soaps-240201',
                'blog-revealing-the-eternal-beauty-of-slate-an-exploration-into-the-world-of-elegance-240208',
                'blog-the-timeless-elegance-of-granite-unveiling-the-beauty-and-benefits-240207',
                'blog-unveiling-the-timeless-elegance-a-deep-dive-into-the-world-of-sandstone-240206',
            ],
        ],
        'marble' => [
            'name' => 'Marble',
            'description' => 'Indian marble in its different colours, and where people use it.',
            'stories' => [
                'blog-elegance-and-versatile-applications-of-green-marble-240131',
                'blog-luxury-of-indian-marble-a-guide-to-its-versatile-applications-240202',
                'blog-the-enchanting-elegance-exploring-the-black-beauty-of-marble-240203',
            ],
        ],
        'outdoor-stone' => [
            'name' => 'Outdoor stone',
            'description' => 'Paving, cobbles, pebbles and stone chips for gardens, paths and drives.',
            'stories' => [
                'blog-Future-of-Outdoor-Design-Luxury-Stone-Paving-Trends-for-2025-240128',
                'blog-enhancing-outdoor-spaces-with-natural-stone-paving-240128',
                'blog-introducing-the-world-of-stone-chips-nature-timeless-artistry-240209',
                'blog-natural-cobbles-allure-and-versatile-applications-240125',
                'blog-the-tranquil-beauty-and-creative-applications-of-natural-pebbles-240204',
            ],
        ],
        'craft-and-trade' => [
            'name' => 'Craft and trade',
            'description' => 'Stone handicraft, and the export of Indian stone.',
            'stories' => [
                'blog-sculpting-eternity-the-timeless-artistry-of-stone-handicraft-240210',
                'blog-unlocking-indian-natural-stones-export-potential-240205',
            ],
        ],
    ];

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $filed = 0;

        DB::transaction(function () use ($isDryRun, &$filed): void {
            $position = 0;
            foreach (self::TOPICS as $slug => $definition) {
                $position++;
                $topic = PostCategory::query()->where('slug', $slug)->first();
                $this->line(($topic ? 'Keep topic: ' : 'New topic: ').$definition['name']);
                if ($topic === null && ! $isDryRun) {
                    $topic = PostCategory::query()->create([
                        'slug' => $slug,
                        'name' => $definition['name'],
                        'description' => $definition['description'],
                        'position' => $position,
                    ]);
                }

                foreach (Post::query()->whereNull('post_category_id')->whereIn('slug', $definition['stories'])->orderBy('title')->get() as $story) {
                    $this->line('  '.$story->title);
                    $filed++;
                    if (! $isDryRun) {
                        $story->post_category_id = $topic->id;
                        $story->saveQuietly();
                        $story->draft()->whereNull('post_category_id')->update(['post_category_id' => $topic->id]);
                    }
                }
            }

            if (! $isDryRun) {
                $settings = JournalSetting::current();
                if ($settings->closer_category_id === null) {
                    $settings->closer_category_id = PostCategory::query()->where('slug', self::CLOSER_TOPIC)->value('id');
                    $settings->save();
                }
            }
        });

        $this->info($isDryRun
            ? $filed.' stories would get a topic. Nothing was saved.'
            : $filed.' stories were given a topic. Stories that already had one were left alone.');

        return self::SUCCESS;
    }
}
