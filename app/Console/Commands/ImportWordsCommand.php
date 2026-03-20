<?php

namespace App\Console\Commands;

use App\Domains\Arcade\Models\Level;
use App\Domains\Arcade\Models\LevelWord;
use App\Domains\Arcade\Models\Word;
use App\Domains\Publishing\Models\Language;
use App\Services\ImportProgressTracker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportWordsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:words {--file= : The path to the words.json file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import words and generate levels from a JSON file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Get progress tracker instance if available via session job_id
        $jobId = session('import_job_id');
        $tracker = $jobId ? new ImportProgressTracker($jobId, 100, 'words') : null;

        $path = $this->option('file') ?: base_path('words.json');

        if (!File::exists($path)) {
            $this->warn("File not found at {$path}");
            if ($tracker)
                $tracker->fail("File not found at {$path}");
            return self::FAILURE;
        }

        if ($tracker)
            $tracker->update(5, 'Reading file...');
        $this->info("Reading {$path}...");

        $json = File::get($path);

        // Handle BOM if present
        if (substr($json, 0, 3) == pack("CCC", 0xEF, 0xBB, 0xBF)) {
            $json = substr($json, 3);
        }

        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Invalid JSON: ' . json_last_error_msg());
            if ($tracker)
                $tracker->fail('Invalid JSON: ' . json_last_error_msg());
            return self::FAILURE;
        }

        $languages = Language::all()->keyBy('code');
        $wordsToUpsert = [];

        if ($tracker)
            $tracker->update(10, 'Preparing words for import...');
        $this->info('Preparing words for import...');

        // 1. Prepare Words
        foreach ($data as $theme => $languageData) {
            if (!is_array($languageData))
                continue;

            foreach ($languageData as $langCode => $words) {
                if (!isset($languages[$langCode])) {
                    continue;
                }

                $langId = $languages[$langCode]->id;

                foreach ($words as $word) {
                    $upperWord = mb_strtoupper($word, 'UTF-8');
                    $key = $langId . '_' . $upperWord;

                    $wordsToUpsert[$key] = [
                        'word' => $upperWord,
                        'language_id' => $langId,
                    ];
                }
            }
        }

        if ($tracker)
            $tracker->update(30, 'Upserting ' . count($wordsToUpsert) . ' words...');
        $this->info('Upserting ' . count($wordsToUpsert) . ' words...');

        // Bulk Upsert Words
        foreach (array_chunk($wordsToUpsert, 1000) as $chunk) {
            Word::upsert($chunk, ['word', 'language_id'], ['updated_at']);
        }

        // 2. Refetch Words to get IDs
        if ($tracker)
            $tracker->update(50, 'Refetching word IDs...');
        $this->info('Refetching word IDs...');
        $allWords = Word::all()->groupBy('language_id');

        // Build efficient lookup map: [lang_id][word] => id
        $wordIdMap = [];
        foreach ($allWords as $langId => $wordsCollection) {
            foreach ($wordsCollection as $w) {
                $wordIdMap[$langId][$w->word] = $w->id;
            }
        }

        // 3. Create Levels and Link Words
        if ($tracker)
            $tracker->update(60, 'Generating levels...');
        $this->info('Generating levels...');

        $numLevelsPerTheme = 1;
        $gridSize = 16;
        $levelWordsToUpsert = [];

        foreach ($data as $themeName => $languageData) {
            if (!is_array($languageData))
                continue;

            foreach ($languageData as $langCode => $words) {
                if (!isset($languages[$langCode])) {
                    continue;
                }

                $language = $languages[$langCode];
                $themeDictionary = $words;

                for ($i = 1; $i <= $numLevelsPerTheme; $i++) {
                    // Generate Grid
                    $letters = $this->generateLetterGrid($themeDictionary, $gridSize);
                    $levelName = ucfirst($themeName) . " Level $i";

                    // Create/Update Level
                    $level = Level::updateOrCreate(
                        [
                            'name' => $levelName,
                            'language_id' => $language->id,
                            'theme' => $themeName,
                        ],
                        [
                            'letters' => json_encode($letters),
                            'xp_reward' => 10 * $i,
                        ]
                    );

                    // Prepare LevelWords relationship
                    foreach ($themeDictionary as $themeWordText) {
                        $upperWord = mb_strtoupper($themeWordText, 'UTF-8');

                        if (isset($wordIdMap[$language->id][$upperWord])) {
                            $wordId = $wordIdMap[$language->id][$upperWord];

                            $key = $level->id . '_' . $wordId;
                            $levelWordsToUpsert[$key] = [
                                'level_id' => $level->id,
                                'word_id' => $wordId,
                            ];
                        }
                    }
                }
            }
        }

        if (!empty($levelWordsToUpsert)) {
            if ($tracker)
                $tracker->update(80, 'Linking ' . count($levelWordsToUpsert) . ' words to levels...');
            $this->info('Linking ' . count($levelWordsToUpsert) . ' words to levels...');

            foreach (array_chunk($levelWordsToUpsert, 1000) as $chunk) {
                LevelWord::upsert($chunk, ['level_id', 'word_id'], ['level_id']);
            }
        }

        $this->info('Words and Levels imported successfully!');
        if ($tracker)
            $tracker->complete('Words and levels imported successfully!');

        return self::SUCCESS;
    }

    private function generateLetterGrid(array $dictionary, int $size = 16)
    {
        $gridSize = (int) sqrt($size); // 4x4
        $grid = array_fill(0, $gridSize, array_fill(0, $gridSize, null));

        shuffle($dictionary);
        $wordsToPlace = array_slice($dictionary, 0, 3);

        foreach ($wordsToPlace as $word) {
            $word = mb_strtoupper($word, 'UTF-8');
            $placed = false;
            $attempts = 0;

            while (!$placed && $attempts < 100) {
                $attempts++;
                $tempGrid = $grid;
                $startR = rand(0, $gridSize - 1);
                $startC = rand(0, $gridSize - 1);

                if ($tempGrid[$startR][$startC] !== null) {
                    continue;
                }

                if ($this->placeWordRecursively($tempGrid, $word, 0, $startR, $startC, $gridSize)) {
                    $grid = $tempGrid;
                    $placed = true;
                }
            }
        }

        $common = str_split('EEEEEEEEEEEEAAAAAAAAAIIIIIIIIIOOOOOOOONNNNNNRRRRRRTTTTTTLLLLSSSSUUUDDDDGGGBBCCMMPPFFHHVVWWYYKJXQZ');

        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                if ($grid[$r][$c] === null) {
                    $grid[$r][$c] = $common[array_rand($common)];
                }
            }
        }

        return array_merge(...$grid);
    }

    private function placeWordRecursively(&$grid, $word, $index, $r, $c, $size)
    {
        $grid[$r][$c] = $word[$index];

        if ($index === mb_strlen($word, 'UTF-8') - 1) {
            return true;
        }

        $neighbors = [];
        $directions = [
            [-1, -1],
            [-1, 0],
            [-1, 1],
            [0, -1],
            [0, 1],
            [1, -1],
            [1, 0],
            [1, 1],
        ];

        foreach ($directions as $dir) {
            $nr = $r + $dir[0];
            $nc = $c + $dir[1];

            if ($nr >= 0 && $nr < $size && $nc >= 0 && $nc < $size && $grid[$nr][$nc] === null) {
                $neighbors[] = [$nr, $nc];
            }
        }

        shuffle($neighbors);

        foreach ($neighbors as $next) {
            if ($this->placeWordRecursively($grid, $word, $index + 1, $next[0], $next[1], $size)) {
                return true;
            }
        }

        $grid[$r][$c] = null;
        return false;
    }
}
