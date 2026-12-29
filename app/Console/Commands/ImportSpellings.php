<?php

namespace App\Console\Commands;

use App\Models\NameSpelling;
use App\Models\Person;
use App\Support\FamilyCsv;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ImportSpellings extends Command
{
    protected $signature = 'family:import-spellings {file : A CSV file with the columns word and ajami}
        {--checked : Mark these spellings as checked by someone who reads Ajami}';

    protected $description = 'Load the Ajami spelling of each word used in names';

    public function handle(): int
    {
        try {
            $rows = FamilyCsv::read($this->argument('file'), ['word', 'ajami']);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $rows = array_filter($rows, fn ($row) => $row['word'] !== '' && $row['ajami'] !== '');

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $spelling = NameSpelling::firstOrNew(['word' => NameSpelling::key($row['word'])]);

                // A checked spelling is only replaced by another checked one.
                if (! $spelling->checked || $this->option('checked')) {
                    $spelling->fill(['ajami' => $row['ajami'], 'checked' => $this->option('checked')])->save();
                }
            }
        });

        NameSpelling::forget();
        Person::chunkById(500, fn ($people) => $people->each->refreshSearchText());
        $this->info(count($rows).' spellings loaded.');

        return self::SUCCESS;
    }
}
