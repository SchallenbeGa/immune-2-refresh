<?php

namespace App\Console\Commands;

use Database\Seeders\TranslationSeeder;
use Illuminate\Console\Command;

class ImportTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:import';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import translations from translations.json file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting translation import...');

        $seeder = new TranslationSeeder;
        $seeder->setCommand($this);
        $seeder->run();

        return Command::SUCCESS;
    }
}
