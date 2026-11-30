<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectShareLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectShareLink>
 */
class ProjectShareLinkFactory extends Factory
{
    /**
     * @return array<model-property<ProjectShareLink>, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->optional()->words(3, true),
            'share_secret' => ProjectShareLink::generateSecret(),
            'public_until' => null,
            'project_id' => Project::factory(),
            'organization_id' => Organization::factory(),
        ];
    }

    public function forProject(Project $project): self
    {
        return $this->state(fn (array $attributes): array => [
            'project_id' => $project->getKey(),
            'organization_id' => $project->organization_id,
        ]);
    }

    public function expired(): self
    {
        return $this->state(fn (array $attributes): array => [
            'public_until' => now()->subDay(),
        ]);
    }
}
