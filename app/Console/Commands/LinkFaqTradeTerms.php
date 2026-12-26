<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsTextCorrections;
use App\Services\FaqTradeTerms;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:link-faq-terms {--dry-run : List the old and new text without saving} {--restore= : Put the old text back from an undo file}')]
#[Description('Make the FAQ answers read the trade terms from the company settings')]
class LinkFaqTradeTerms extends Command
{
    use RunsTextCorrections;

    public function handle(FaqTradeTerms $corrections): int
    {
        return $this->runCorrections($corrections, 'faq-terms');
    }
}
