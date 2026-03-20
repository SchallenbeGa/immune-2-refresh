<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Seeder;

class AgentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $website = Website::first();

        if ($website) {
            $workflow = [
                'nodes' => [
                    ['id' => 'node_1', 'type' => 'trigger', 'label' => 'Schedule (Every 6h)', 'x' => 50, 'y' => 200, 'data' => ['schedule' => '0 */6 * * *']],
                    ['id' => 'node_2', 'type' => 'action', 'label' => 'Web Search', 'x' => 300, 'y' => 200, 'data' => ['search_query' => 'AI Technology Trends']],
                    ['id' => 'node_3', 'type' => 'action', 'label' => 'URL Scraper', 'x' => 550, 'y' => 200, 'data' => []],
                    ['id' => 'node_4', 'type' => 'action', 'label' => 'AI Writer', 'x' => 800, 'y' => 200, 'data' => ['model' => 'gemma3:latest']],
                    ['id' => 'node_5', 'type' => 'action', 'label' => 'Create Article', 'x' => 1050, 'y' => 200, 'data' => ['article_title' => 'The Future of AI', 'article_status' => 'draft']],
                ],
                'connections' => [
                    ['from' => 'node_1', 'to' => 'node_2'],
                    ['from' => 'node_2', 'to' => 'node_3'],
                    ['from' => 'node_3', 'to' => 'node_4'],
                    ['from' => 'node_4', 'to' => 'node_5'],
                ],
            ];

            $website->agent_workflow = $workflow;
            $website->save();

            $this->command->info('Agent Workflow seeded for website: ' . $website->name);
        } else {
            $this->command->warn('No website found to seed agent workflow.');
        }
    }
}
