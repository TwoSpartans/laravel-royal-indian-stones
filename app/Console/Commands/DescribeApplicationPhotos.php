<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsTextCorrections;
use App\Services\ApplicationPhotoText;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:describe-applications {--dry-run : List the old and new text without saving} {--restore= : Put the old text back from an undo file}')]
#[Description('Give the application photos plain captions and hide the two photos whose stone is not confirmed')]
class DescribeApplicationPhotos extends Command
{
    use RunsTextCorrections;

    public function handle(ApplicationPhotoText $texts): int
    {
        return $this->runCorrections($texts, 'applications');
    }
}
