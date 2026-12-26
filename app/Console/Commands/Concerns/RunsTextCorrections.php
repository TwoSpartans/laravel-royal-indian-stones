<?php

namespace App\Console\Commands\Concerns;

use App\Services\AuditTextCorrections;
use Illuminate\Support\Facades\File;

/**
 * Lists text changes, saves them after a confirmed backup with an undo file, and puts them back.
 */
trait RunsTextCorrections
{
    protected function runCorrections(AuditTextCorrections $corrections, string $undoPrefix): int
    {
        $undoFile = $this->option('restore');
        if (is_string($undoFile) && $undoFile !== '') {
            return $this->restoreCorrections($corrections, $undoFile);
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

        $path = storage_path('app/private/content-fixes/'.$undoPrefix.'-'.now()->format('Ymd-His').'.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($found, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $corrections->apply($found);

        $this->info(count($found).' fields changed.');
        $this->info('To undo: php artisan '.$this->getName().' --restore="'.$path.'"');

        return self::SUCCESS;
    }

    private function restoreCorrections(AuditTextCorrections $corrections, string $undoFile): int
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
