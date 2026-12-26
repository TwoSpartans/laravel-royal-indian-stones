<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What staff chose for the blog page. There is one row.
 */
#[Fillable(['eyebrow', 'heading_lead', 'heading_emphasis', 'introduction', 'caption', 'cover_image', 'cover_image_alt', 'cover_button', 'edit_kicker', 'edit_heading', 'edit_post_ids', 'shop_enabled', 'shop_kicker', 'shop_heading', 'shop_button', 'shop_product_ids', 'closer_enabled', 'closer_kicker', 'closer_heading', 'closer_category_id', 'maker_post_id', 'maker_enabled', 'maker_eyebrow', 'maker_heading', 'maker_body', 'maker_label', 'maker_path', 'maker_image', 'maker_image_alt', 'list_heading'])]
class JournalSetting extends Model
{
    /** The name of the blog in titles, breadcrumbs and links. */
    public const NAME = 'The Journal';

    public const COVER_IMAGE = 'assets/img/slide/slide-1.jpg';

    public const PEOPLE_IMAGE = 'assets/img/about.jpg';

    /** Lines that stay empty when staff leave them empty. */
    public const OPTIONAL = ['heading_emphasis', 'caption'];

    protected $attributes = [
        'eyebrow' => '',
        'heading_lead' => '',
        'heading_emphasis' => 'Indian stone.',
        'introduction' => '',
        'caption' => 'Umaid Bhawan Palace, built in Jodhpur sandstone.',
        'edit_kicker' => '',
        'edit_heading' => '',
        'closer_kicker' => '',
        'closer_heading' => '',
        'shop_enabled' => true,
        'maker_enabled' => true,
        'closer_enabled' => true,
    ];

    public function closerCategory(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'closer_category_id');
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::query()->create();
    }

    /**
     * The wording used wherever staff leave a line empty.
     *
     * @return array<string, string>
     */
    public static function standard(): array
    {
        return [
            'eyebrow' => self::NAME,
            'heading_lead' => 'Stories in',
            'introduction' => 'Notes on sandstone, marble, granite and the other stones we cut in Jodhpur, from the quarry face to the finished floor.',
            'cover_button' => 'Read the stories',
            'cover_image_alt' => 'Umaid Bhawan Palace in Jodhpur, built in golden sandstone',
            'edit_kicker' => 'The Edit',
            'edit_heading' => 'Good places to start',
            'shop_kicker' => 'From the catalogue',
            'shop_heading' => 'See the stones',
            'shop_button' => 'Shop all stones',
            'maker_eyebrow' => 'About us',
            'maker_heading' => 'The company behind the stone',
            'maker_body' => (string) CompanySetting::current()->summary,
            'maker_label' => 'About Royal Indian Stones',
            'maker_image_alt' => 'Sample slabs of Indian granite, marble, and sandstone on a showroom wall',
            'closer_kicker' => 'A Closer Look',
            'closer_heading' => 'More on this topic',
            'list_heading' => 'More stories',
        ];
    }

    /**
     * What a visitor reads on this line.
     */
    public function text(string $field): string
    {
        $saved = trim((string) $this->getAttribute($field));
        if ($saved !== '' || in_array($field, self::OPTIONAL, true)) {
            return $saved;
        }

        return self::standard()[$field] ?? '';
    }

    /**
     * @return list<int>
     */
    public function idList(string $field): array
    {
        $ids = [];
        foreach ((array) $this->getAttribute($field) as $id) {
            if (is_numeric($id) && (int) $id > 0) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    protected function casts(): array
    {
        return [
            'edit_post_ids' => 'array',
            'closer_post_ids' => 'array',
            'shop_product_ids' => 'array',
            'shop_enabled' => 'boolean',
            'maker_enabled' => 'boolean',
            'closer_enabled' => 'boolean',
        ];
    }
}
