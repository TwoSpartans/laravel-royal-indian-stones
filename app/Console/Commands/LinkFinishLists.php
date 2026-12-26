<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsTextCorrections;
use App\Models\Category;
use App\Services\FinishLists;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:link-finishes
    {--category= : Only the stones of this category, for example granite}
    {--use= : Where the lists differ, keep the finish "list", the page "text" or "both"}
    {--dry-run : List the old and new text without saving}
    {--restore= : Put the old text back from an undo file}')]
#[Description('Make stone texts read the finish list, and report stones whose text names other finishes')]
class LinkFinishLists extends Command
{
    use RunsTextCorrections;

    public function handle(FinishLists $lists): int
    {
        $category = $this->option('category');
        if ($category !== null && ! Category::query()->where('slug', $category)->exists()) {
            $this->error('There is no category at /'.$category);

            return self::FAILURE;
        }

        $decision = $this->option('use');
        if (! in_array($decision, [null, FinishLists::USE_LIST, FinishLists::USE_TEXT, FinishLists::USE_BOTH], true)) {
            $this->error('Write --use=list, --use=text or --use=both.');

            return self::FAILURE;
        }

        return $this->runCorrections($lists->decide($category, $decision), 'finishes');
    }
}
