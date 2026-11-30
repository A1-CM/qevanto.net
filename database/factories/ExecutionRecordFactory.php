<?php

namespace Database\Factories;

use App\Models\ExecutionRecord;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExecutionRecord>
 */
class ExecutionRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->words(3, true),
            'source' => 'manual',
            'status' => 'recorded',
            'metadata' => [],
        ];
    }
}
