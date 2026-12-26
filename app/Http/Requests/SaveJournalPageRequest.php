<?php

namespace App\Http\Requests;

use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Services\JournalLanding;
use App\Support\JournalDestination;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveJournalPageRequest extends FormRequest
{
    /** Each text on the page and the most characters it may have. */
    public const TEXTS = [
        'eyebrow' => 80,
        'heading_lead' => 80,
        'heading_emphasis' => 80,
        'introduction' => 500,
        'cover_button' => 40,
        'caption' => 180,
        'cover_image_alt' => 180,
        'edit_kicker' => 80,
        'edit_heading' => 160,
        'shop_kicker' => 80,
        'shop_heading' => 160,
        'shop_button' => 40,
        'maker_eyebrow' => 80,
        'maker_heading' => 160,
        'maker_body' => 500,
        'maker_label' => 40,
        'maker_image_alt' => 180,
        'closer_kicker' => 80,
        'closer_heading' => 160,
        'list_heading' => 160,
    ];

    public const SWITCHES = ['shop_enabled', 'maker_enabled', 'closer_enabled'];

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_site_admin;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [];
        foreach (self::TEXTS as $field => $max) {
            $rules[$field] = ['nullable', 'string', 'max:'.$max];
        }
        foreach (self::SWITCHES as $field) {
            $rules[$field] = ['nullable', 'boolean'];
        }

        return [
            ...$rules,
            'cover' => $this->photoRules(),
            'remove_cover' => ['nullable', 'boolean'],
            'maker_photo' => $this->photoRules(),
            'remove_maker_photo' => ['nullable', 'boolean'],
            'edit_posts' => ['nullable', 'array', 'max:'.JournalLanding::EDIT_SIZE],
            'edit_posts.*' => ['bail', 'integer', 'distinct', $this->publishedStory()],
            'shop_products' => ['nullable', 'array', 'max:'.JournalLanding::SHOP_LIMIT],
            'shop_products.*' => ['bail', 'integer', 'distinct', function (string $attribute, mixed $value, Closure $fail): void {
                if (! Product::query()->published()->whereKey($value)->exists()) {
                    $fail('This product is not on sale any more. Choose another one.');
                }
            }],
            'maker_link' => ['nullable', 'in:page,story'],
            'maker_path' => ['nullable', 'string', 'max:200', function (string $attribute, mixed $value, Closure $fail): void {
                if ($this->input('maker_link') !== 'story' && is_string($value) && trim($value) !== '' && ! JournalDestination::exists($value)) {
                    $fail('There is no page at this address. Copy the address of a page on this website, for example /aboutus.');
                }
            }],
            'maker_story' => ['bail', 'nullable', 'integer', $this->publishedStory(), function (string $attribute, mixed $value, Closure $fail): void {
                if ($this->input('maker_link') === 'story' && in_array((int) $value, array_map(intval(...), (array) $this->input('edit_posts')), true)) {
                    $fail('This story is already in The Edit. Choose another one.');
                }
            }],
            'closer_category_id' => ['bail', 'nullable', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (! PostCategory::query()->active()->whereKey($value)->exists()) {
                    $fail('This topic is switched off. Choose another one.');
                }
            }],
        ];
    }

    /**
     * @return list<Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $settings = JournalSetting::current();
            foreach ([['cover', 'cover_image', 'cover_image_alt'], ['maker_photo', 'maker_image', 'maker_image_alt']] as [$upload, $column, $description]) {
                $hasOwnPhoto = $this->hasFile($upload) || (filled($settings->{$column}) && ! $this->boolean('remove_'.$upload));
                if ($hasOwnPhoto && blank($this->input($description))) {
                    $validator->errors()->add($description, 'Describe the photo for people who cannot see it.');
                }
            }
            if ($this->boolean('maker_enabled') && $this->input('maker_link') === 'story' && blank($this->input('maker_story'))) {
                $validator->errors()->add('maker_story', 'Choose a story, or link to a page instead.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max' => 'Keep this under :max characters.',
            'cover.mimes' => 'Use a JPG, PNG or WebP photo.',
            'cover.max' => 'Use a photo smaller than 5 MB.',
            'cover.uploaded' => 'This photo could not be uploaded. Use one smaller than 5 MB.',
            'maker_photo.mimes' => 'Use a JPG, PNG or WebP photo.',
            'maker_photo.max' => 'Use a photo smaller than 5 MB.',
            'maker_photo.uploaded' => 'This photo could not be uploaded. Use one smaller than 5 MB.',
            'edit_posts.max' => 'Choose at most :max stories.',
            'edit_posts.*.distinct' => 'This story is chosen twice.',
            'shop_products.max' => 'Choose at most :max products.',
            'shop_products.*.distinct' => 'This product is chosen twice.',
        ];
    }

    /**
     * Put the texts, switches and choices on the settings. Photos are handled apart, because a preview never stores one.
     *
     * @param  array<string, mixed>  $data
     */
    public static function apply(JournalSetting $settings, array $data): JournalSetting
    {
        foreach (array_keys(self::TEXTS) as $field) {
            if (array_key_exists($field, $data)) {
                $settings->{$field} = trim((string) $data[$field]);
            }
        }
        foreach (self::SWITCHES as $field) {
            if (array_key_exists($field, $data)) {
                $settings->{$field} = (bool) $data[$field];
            }
        }

        $ids = fn (string $field): ?array => array_values(array_unique(array_map(intval(...), (array) ($data[$field] ?? [])))) ?: null;
        $linksToStory = ($data['maker_link'] ?? 'page') === 'story';
        $path = trim((string) ($data['maker_path'] ?? ''));
        $settings->edit_post_ids = $ids('edit_posts');
        $settings->shop_product_ids = $ids('shop_products');
        $settings->closer_category_id = ($data['closer_category_id'] ?? null) ?: null;
        $settings->maker_post_id = $linksToStory ? (($data['maker_story'] ?? null) ?: null) : null;
        $settings->maker_path = $linksToStory || $path === '' ? null : JournalDestination::normalize($path);

        return $settings;
    }

    /**
     * @return list<string>
     */
    private function photoRules(): array
    {
        return ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
    }

    private function publishedStory(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! Post::query()->published()->whereKey($value)->exists()) {
                $fail('This story is not published any more. Choose another one.');
            }
        };
    }
}
