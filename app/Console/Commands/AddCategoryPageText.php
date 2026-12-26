<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsTextCorrections;
use App\Services\CategoryPageText;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:add-category-text {--dry-run : List the old and new text without saving} {--restore= : Put the old text back from an undo file}')]
#[Description('Add the approved heading, introduction, comparison and questions to category pages')]
class AddCategoryPageText extends Command
{
    use RunsTextCorrections;

    public function handle(CategoryPageText $texts): int
    {
        return $this->runCorrections($texts, 'category-text');
    }
}
