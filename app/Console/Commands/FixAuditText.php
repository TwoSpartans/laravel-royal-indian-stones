<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsTextCorrections;
use App\Services\AuditTextCorrections;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:fix-audit-text {--dry-run : List the old and new text without saving} {--restore= : Put the old text back from an undo file}')]
#[Description('Correct the spelling mistakes and wrong photo descriptions found in the website audit')]
class FixAuditText extends Command
{
    use RunsTextCorrections;

    public function handle(AuditTextCorrections $corrections): int
    {
        return $this->runCorrections($corrections, 'audit');
    }
}
