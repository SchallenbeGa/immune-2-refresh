<?php

namespace App\Console\Commands;

use App\Domains\Publishing\Models\SiteText;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportTranslationsCommand extends Command
{
    protected $signature = 'import:translations';
    protected $description = 'Import translations from translations.json file';

    public function handle()
    {
        $path = base_path('translations.json');

        if (!File::exists($path)) {
            $this->warn("translations.json not found at {$path}");
            return self::FAILURE;
        }

        $this->info('Reading translations.json...');

        // Read file content
        $json = File::get($path);
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Invalid JSON in translations.json: ' . json_last_error_msg());
            return self::FAILURE;
        }

        $this->info('Preparing data for import...');

        $upsertData = [];
        $timestamp = now();

        foreach ($data as $key => $translations) {
            foreach ($translations as $lang => $value) {
                $upsertData[] = [
                    'key' => $key,
                    'lang' => $lang,
                    'value' => $value,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }
        }

        $totalRecords = count($upsertData);
        $this->info("Found {$totalRecords} translation entries. Inserting in chunks...");

        $bar = $this->getOutput()->createProgressBar($totalRecords);
        $bar->start();

        $chunkSize = 1000;
        foreach (array_chunk($upsertData, $chunkSize) as $chunk) {
            SiteText::upsert($chunk, ['key', 'lang'], ['value', 'updated_at']);
            $bar->advance(count($chunk));
        }

        $bar->finish();
        $this->newLine();
        $this->info('Translations imported successfully.');

        return self::SUCCESS;
    }
}
