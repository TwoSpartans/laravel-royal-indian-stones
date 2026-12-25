<?php

namespace App\Console\Commands;

use App\Services\AuditTextCorrections;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('content:fix-audit-text {--dry-run : List the old and new text without saving} {--restore= : Put the old text back from an undo file}')]
#[Description('Correct the spelling mistakes and wrong photo descriptions found in the website audit')]
class FixAuditText extends Command
{
    public function handle(AuditTextCorrections $corrections): int
    {
        $undoFile = $this->option('restore');
        if (is_string($undoFile) && $undoFile !== '') {
            return $this->restore($corrections, $undoFile);
        }

        $found = $corrections->find();
        foreach ($found as $correction) {
            $this->line($correction['label']);
            foreach ($correction['parts'] as $part) {
                $this->line('  old: '.$part['old']);
                $this->line('  new: '.$part['new']);
            }
        }
        foreach ($corrections->unresolved() as $label) {
            $this->warn('Not changed, needs a person: '.$label);
        }

        if ($found === []) {
            $this->info('Nothing to correct.');

            return self::SUCCESS;
        }

        $this->newLine();
        if ($this->option('dry-run')) {
            $this->info(count($found).' fields would change. Nothing was saved.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Have you made a database backup, and do you want to save these '.count($found).' changes?')) {
            $this->warn('Nothing was saved.');

            return self::FAILURE;
        }

        $path = storage_path('app/private/content-fixes/audit-'.now()->format('Ymd-His').'.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($found, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $corrections->apply($found);

        $this->info(count($found).' fields changed.');
        $this->info('To undo: php artisan content:fix-audit-text --restore="'.$path.'"');

        return self::SUCCESS;
    }

    private function restore(AuditTextCorrections $corrections, string $undoFile): int
    {
        if (! File::isFile($undoFile)) {
            $this->error('There is no undo file at '.$undoFile);

            return self::FAILURE;
        }

        $saved = json_decode(File::get($undoFile), true, 512, JSON_THROW_ON_ERROR);
        $skipped = $corrections->restore($saved);
        foreach ($skipped as $label) {
            $this->warn('Left alone, because it was edited later: '.$label);
        }
        $this->info(count($saved) - count($skipped).' fields put back.');

        return self::SUCCESS;
    }
}
