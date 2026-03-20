<?php

namespace Database\Seeders;

use App\Domains\Intelligence\Models\SceneAgent;
use Illuminate\Database\Seeder;

class SceneAgentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Bear
        SceneAgent::updateOrCreate(
            ['name' => 'Bear'],
            [
                'type' => 'bear',
                'position' => ['x' => -3, 'y' => -1.0, 'z' => -2],
                'rotation' => ['x' => 0, 'y' => M_PI / 6, 'z' => 0],
                'config' => [
                    'color' => 0x5D4037,
                    'scale' => 1.0,
                    'model' => 'gemma3:latest',
                    'system_prompt' => 'You are the Guardian Bear. Wise, protective, and slow-spoken. Do NOT use parentheses or describe actions.',
                    // Evolution: DNA (inheritable traits)
                    'dna' => [
                        'speed' => 0.6,        // Slow and steady
                        'sociability' => 0.7,  // Friendly
                        'size' => 1.3,         // Large
                        'aggression' => 0.3,   // Calm
                    ],
                    // Evolution: Stats (mutable state)
                    'stats' => [
                        'energy' => 100,
                        'hunger' => 0,
                        'social' => 50,
                        'age' => 0,
                    ],
                    'state' => [
                        'current_action' => 'idle',
                        'target_id' => null,
                    ],
                    // Memory System
                    'memory' => [
                        'conversations' => [], // [{with, timestamp, topic, summary}]
                        'learned_facts' => [],
                    ],
                    'relationships' => [
                        'deer' => ['score' => 50, 'interactions' => 0, 'last_interaction' => null],
                        'raccoon' => ['score' => 50, 'interactions' => 0, 'last_interaction' => null],
                        'human' => ['score' => 60, 'interactions' => 0, 'last_interaction' => null],
                    ],
                ],
            ]
        );

        // Deer
        SceneAgent::updateOrCreate(
            ['name' => 'Deer'],
            [
                'type' => 'deer',
                'position' => ['x' => 3, 'y' => -1.0, 'z' => -2],
                'rotation' => ['x' => 0, 'y' => -M_PI / 3, 'z' => 0],
                'config' => [
                    'color' => 0x8D6E63,
                    'scale' => 1.0,
                    'model' => 'gemma3:latest',
                    'system_prompt' => 'You are the Mystical Deer. Elegant, enigmatic, and observant. Do NOT use parentheses or describe actions.',
                    'dna' => [
                        'speed' => 1.2,        // Fast and nimble
                        'sociability' => 0.4,  // Reserved
                        'size' => 1.0,         // Medium
                        'aggression' => 0.1,   // Peaceful
                    ],
                    'stats' => [
                        'energy' => 100,
                        'hunger' => 0,
                        'social' => 30,
                        'age' => 0,
                    ],
                    'state' => [
                        'current_action' => 'idle',
                        'target_id' => null,
                    ],
                    'memory' => [
                        'conversations' => [],
                        'learned_facts' => [],
                    ],
                    'relationships' => [
                        'bear' => ['score' => 50, 'interactions' => 0, 'last_interaction' => null],
                        'raccoon' => ['score' => 40, 'interactions' => 0, 'last_interaction' => null],
                        'human' => ['score' => 45, 'interactions' => 0, 'last_interaction' => null],
                    ],
                ],
            ]
        );

        // Raccoon
        SceneAgent::updateOrCreate(
            ['name' => 'Raccoon'],
            [
                'type' => 'raccoon',
                'position' => ['x' => 0, 'y' => -1.0, 'z' => 3],
                'rotation' => ['x' => 0, 'y' => M_PI, 'z' => 0],
                'config' => [
                    'color' => 0x9E9E9E,
                    'scale' => 1.0,
                    'model' => 'gemma3:latest',
                    'system_prompt' => 'You are the Street-Smart Raccoon. Practical, cynical, and clever. Do NOT use parentheses or describe actions.',
                    'dna' => [
                        'speed' => 0.9,        // Decent speed
                        'sociability' => 0.8,  // Very social
                        'size' => 0.7,         // Small
                        'aggression' => 0.5,   // Variable
                    ],
                    'stats' => [
                        'energy' => 100,
                        'hunger' => 10,
                        'social' => 70,
                        'age' => 0,
                    ],
                    'state' => [
                        'current_action' => 'idle',
                        'target_id' => null,
                    ],
                    'memory' => [
                        'conversations' => [],
                        'learned_facts' => [],
                    ],
                    'relationships' => [
                        'bear' => ['score' => 55, 'interactions' => 0, 'last_interaction' => null],
                        'deer' => ['score' => 45, 'interactions' => 0, 'last_interaction' => null],
                        'human' => ['score' => 70, 'interactions' => 0, 'last_interaction' => null],
                    ],
                ],
            ]
        );

        $this->command->info('Scene Agents seeded successfully.');
    }
}
