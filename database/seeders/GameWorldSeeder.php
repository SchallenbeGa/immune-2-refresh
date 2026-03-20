<?php

namespace Database\Seeders;

use App\Domains\Intelligence\Models\SceneObject;
use App\Domains\Intelligence\Models\SceneTrigger;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class GameWorldSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Find or Create a Workflow for the Quest
        // For now, we'll link to the existing 'tour' workflow if available, or just leave it null
        $tourWorkflow = Workflow::where('name', 'tour')->first();
        $workflowId = $tourWorkflow ? $tourWorkflow->id : null;

        // 2. See Triggers
        SceneTrigger::updateOrCreate(
            ['name' => 'Quest Start'],
            [
                'type' => 'interact', // Requires pressing 'E'
                'position' => ['x' => 5, 'y' => 0, 'z' => 5],
                'radius' => 3.0,
                'workflow_id' => $workflowId,
                'message' => 'Press E to start the Forest Tour',
            ]
        );

        SceneTrigger::updateOrCreate(
            ['name' => 'Mystery Zone'],
            [
                'type' => 'zone', // Passive trigger
                'position' => ['x' => -10, 'y' => 0, 'z' => -10],
                'radius' => 5.0,
                'workflow_id' => null, // Maybe just a UI warning?
                'message' => 'You feel a strange energy here...',
            ]
        );

        // 3. Seed Objects (Trees, Rocks)
        // Clear existing procedural objects to avoid duplication on re-seed
        SceneObject::truncate();

        // Signpost near Quest Start
        SceneObject::create([
            'type' => 'sign',
            'position' => ['x' => 4.5, 'y' => 0, 'z' => 4.5],
            'rotation' => ['x' => 0, 'y' => -0.5, 'z' => 0],
            'scale' => ['x' => 1, 'y' => 1, 'z' => 1],
            'config' => ['text' => 'Tours Here ->'],
        ]);

        // Procedural Trees (Database Driven!)
        for ($i = 0; $i < 20; $i++) {
            SceneObject::create([
                'type' => 'tree',
                'position' => [
                    'x' => rand(-40, 40),
                    'y' => 0,
                    'z' => rand(-40, 40),
                ],
                // Random Y rotation
                'rotation' => ['x' => 0, 'y' => rand(0, 360) * (M_PI / 180), 'z' => 0],
                'scale' => ['x' => 0.8 + (rand(0, 40) / 100), 'y' => 0.8 + (rand(0, 40) / 100), 'z' => 0.8 + (rand(0, 40) / 100)],
                'config' => ['model' => 'tree_default'],
            ]);
        }

        // Procedural Rocks
        for ($i = 0; $i < 10; $i++) {
            SceneObject::create([
                'type' => 'rock',
                'position' => [
                    'x' => rand(-30, 30),
                    'y' => 0,
                    'z' => rand(-30, 30),
                ],
                'rotation' => ['x' => 0, 'y' => rand(0, 360), 'z' => 0],
                'scale' => ['x' => 0.5, 'y' => 0.5, 'z' => 0.5],
                'config' => ['model' => 'rock_mossy'],
            ]);
        }

        $this->command->info('Game World (Triggers & Objects) seeded.');
    }
}
