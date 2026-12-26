<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wording of the earlier design. A saved value that was never changed
     * is cleared, so the page shows the new standard wording.
     *
     * @var array<string, list<string>>
     */
    private const EARLIER_WORDING = [
        'edit_kicker' => ['01 / The Edit', '01 / Latest'],
        'edit_heading' => ['For a beautifully lived-in home.', 'From the quarry to the building.'],
        'closer_kicker' => ['02 / A closer look'],
        'closer_heading' => ['Know the materials. Love the details.', 'Know the materials. Care for the surface.'],
        'maker_eyebrow' => ['The hands behind the craft'],
        'maker_label' => ['Meet the makers'],
    ];

    public function up(): void
    {
        Schema::table('journal_settings', function (Blueprint $table) {
            $table->string('cover_button', 40)->nullable();
            $table->boolean('shop_enabled')->default(true);
            $table->string('shop_kicker', 80)->nullable();
            $table->string('shop_heading', 160)->nullable();
            $table->string('shop_button', 40)->nullable();
            $table->json('shop_product_ids')->nullable();
            $table->boolean('closer_enabled')->default(true);
            $table->string('list_heading', 160)->nullable();
        });

        foreach (DB::table('journal_settings')->get() as $settings) {
            $changes = [];
            foreach (self::EARLIER_WORDING as $field => $wording) {
                if (in_array($settings->{$field}, $wording, true)) {
                    $changes[$field] = '';
                }
            }
            if ($this->peoplePanelWasNeverWritten($settings)) {
                $changes['maker_post_id'] = null;
            }
            if ($changes !== []) {
                DB::table('journal_settings')->where('id', $settings->id)->update($changes);
            }
        }
    }

    public function down(): void
    {
        Schema::table('journal_settings', function (Blueprint $table) {
            $table->dropColumn([
                'cover_button',
                'shop_enabled',
                'shop_kicker',
                'shop_heading',
                'shop_button',
                'shop_product_ids',
                'closer_enabled',
                'list_heading',
            ]);
        });
    }

    /**
     * The people panel was hidden for a while. A leftover story link without
     * any text of its own would send readers to an unrelated story.
     */
    private function peoplePanelWasNeverWritten(object $settings): bool
    {
        return trim((string) $settings->maker_heading) === ''
            && trim((string) $settings->maker_body) === ''
            && trim((string) $settings->maker_image) === '';
    }
};
