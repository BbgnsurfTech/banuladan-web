<?php

namespace App\Console\Commands;

use App\Support\FrontPage;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportFrontPage extends Command
{
    protected $signature = 'family:front-page {file : A JSON file with the family\'s own texts for the front page}';

    protected $description = 'Load the family story and titles shown on the front page';

    public function handle(): int
    {
        if (! is_file($this->argument('file'))) {
            $this->error('There is no file with this name.');

            return self::FAILURE;
        }

        try {
            FrontPage::save(file_get_contents($this->argument('file')));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('The front page now shows these texts.');

        return self::SUCCESS;
    }
}
