<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\SiteText;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class TranslationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $path = base_path('translations.json');

        if (! File::exists($path)) {
            $this->command->warn("translations.json not found at {$path}");

            return;
        }

        $this->command->info('Reading translations.json...');

        // Read file content
        $json = File::get($path);
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->command->error('Invalid JSON in translations.json: '.json_last_error_msg());

            return;
        }

        $this->command->info('Preparing data for import...');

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
        $this->command->info("Found {$totalRecords} translation entries. Inserting in chunks...");

        $bar = $this->command->getOutput()->createProgressBar($totalRecords);
        $bar->start();

        $chunkSize = 1000;
        foreach (array_chunk($upsertData, $chunkSize) as $chunk) {
            SiteText::upsert($chunk, ['key', 'lang'], ['value', 'updated_at']);
            $bar->advance(count($chunk));
        }

        $bar->finish();
        $this->command->newLine();
        $this->command->info('Translations imported successfully.');
    }
}
