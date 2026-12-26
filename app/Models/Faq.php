<?php

namespace App\Models;

use App\Support\SampleOffer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['question', 'answer', 'position'])]
class Faq extends Model
{
    /**
     * Trade terms an answer can show by writing their name in braces, for example {port}. {samples} shows the sample shop terms.
     */
    public const TERMS = ['minimum_order', 'container_quantity', 'time_to_port', 'payment_standard', 'payment_custom', 'port', 'inspection'];

    /**
     * The answer with the current trade terms filled in.
     */
    public function answerHtml(): string
    {
        $settings = CompanySetting::current();
        $terms = [];
        foreach (self::TERMS as $term) {
            $terms['{'.$term.'}'] = e(rtrim((string) $settings->{$term}, '. '));
        }

        if (str_contains($this->answer, '{samples}')) {
            $terms['{samples}'] = e(rtrim((new SampleOffer(SampleSetting::current()))->summary(), '. '));
        }

        return strtr($this->answer, $terms);
    }
}
