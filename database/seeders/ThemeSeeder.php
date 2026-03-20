<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\Theme;
use Illuminate\Database\Seeder;

class ThemeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Theme::create([
            'name' => 'theme-v0',
            'css' => file_get_contents(database_path('seeders/theme-v0.css')),
            'is_active' => true,
        ]);

        Theme::create([
            'name' => 'theme-v1',
            'css' => file_get_contents(database_path('seeders/theme-v1.css')),
            'is_active' => false,
        ]);
    }
}
