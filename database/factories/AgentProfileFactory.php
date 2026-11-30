<?php

namespace Database\Factories;

use App\Models\AgentProfile;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgentProfile>
 */
class AgentProfileFactory extends Factory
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
            'name' => fake()->words(2, true),
            'slug' => fake()->unique()->slug(2),
            'category' => 'General',
            'responsibility' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'status' => 'active',
            'capabilities' => [],
            'metadata' => [],
        ];
    }
}
