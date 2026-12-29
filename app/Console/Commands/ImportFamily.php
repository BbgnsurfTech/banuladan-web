<?php

namespace App\Console\Commands;

use App\Support\FamilyImport;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportFamily extends Command
{
    protected $signature = 'family:import {file : A CSV file with at least record_id and name}
        {--check : Check the file and write nothing}
        {--update : Also change people who are already recorded}';

    protected $description = 'Load a family list into the record';

    public function handle(): int
    {
        $import = new FamilyImport($this->argument('file'), $this->option('update'));

        try {
            $ok = $import->check();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $ok) {
            $this->error('Nothing was imported. Correct these first:');
            $this->show($import->errors);

            return self::FAILURE;
        }

        $this->info("{$import->added} new people in the file.");

        if ($import->differences) {
            $this->warn(count($import->differences).' already recorded, but different in the file. '
                .($this->option('update') ? 'They take the values in the file, and the old ones stay in the history.' : 'They stay as they are unless you add --update.'));
            $this->show($import->differences);
        }

        if ($this->option('check')) {
            $this->line('Check only. Nothing was written.');

            return self::SUCCESS;
        }

        $import->run();
        $this->info("Done: {$import->added} people added, {$import->updated} updated, {$import->marriages} marriages added.");

        return self::SUCCESS;
    }

    private function show(array $lines): void
    {
        foreach (array_slice($lines, 0, 30) as $line) {
            $this->line('  '.$line);
        }

        if (count($lines) > 30) {
            $this->line('  and '.(count($lines) - 30).' more.');
        }
    }
}
