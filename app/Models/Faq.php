<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['question', 'answer', 'position'])]
class Faq extends Model
{
    /**
     * Trade terms an answer can show by writing their name in braces, for example {port}.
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

        return strtr($this->answer, $terms);
    }
}
