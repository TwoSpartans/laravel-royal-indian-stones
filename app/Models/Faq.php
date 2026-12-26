<?php

namespace App\Models;

use App\Support\TradeTermText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['question', 'answer', 'position'])]
class Faq extends Model
{
    /**
     * The answer with the current trade terms filled in.
     */
    public function answerHtml(): string
    {
        return TradeTermText::fillHtml($this->answer);
    }
}
