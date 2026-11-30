<?php

declare(strict_types=1);

namespace Tests\Unit\Endpoint\Api\V1;

use App\Http\Controllers\Api\V1\ProjectShareLinkController;
use App\Models\Project;
use App\Models\ProjectShareLink;
use Illuminate\Support\Carbon;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\UsesClass;

#[UsesClass(ProjectShareLinkController::class)]
class ProjectShareLinkEndpointTest extends ApiEndpointTestAbstract
{
    public function test_index_fails_without_permission_to_update_projects(): void
    {
        // Arrange
        $data = $this->createUserWithPermission(['projects:view']);
        $project = Project::factory()->forOrganization($data->organization)->create();
        ProjectShareLink::factory()->forProject($project)->create();
        Passport::actingAs($data->user);

        // Act
        $response = $this->getJson(route('api.v1.project-share-links.index', [$data->organization->getKey(), $project->getKey()]));

        // Assert
        $response->assertForbidden();
    }

    public function test_index_fails_if_project_belongs_to_other_organization(): void
    {
        // Arrange
        $data = $this->createUserWithPermission(['projects:update']);
        $otherData = $this->createUserWithPermission(['projects:update']);
        $project = Project::factory()->forOrganization($otherData->organization)->create();
        Passport::actingAs($data->user);

        // Act
        $response = $this->getJson(route('api.v1.project-share-links.index', [$data->organization->getKey(), $project->getKey()]));

        // Assert
        $response->assertForbidden();
    }

    public function test_index_returns_share_links_of_the_project_only(): void
    {
        // Arrange
        $data = $this->createUserWithPermission(['projects:update']);
        $project = Project::factory()->forOrganization($data->organization)->create();
        $otherProject = Project::factory()->forOrganization($data->organization)->create();
        ProjectShareLink::factory()->forProject($project)->createMany(2);
        ProjectShareLink::factory()->forProject($otherProject)->create();
        Passport::actingAs($data->user);

        // Act
        $response = $this->getJson(route('api.v1.project-share-links.index', [$data->organization->getKey(), $project->getKey()]));

        // Assert
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
    }

    public function test_store_creates_share_link_with_secret_and_expiry(): void
    {
        // Arrange
        $data = $this->createUserWithPermission(['projects:update']);
        $project = Project::factory()->forOrganization($data->organization)->create();
        Passport::actingAs($data->user);
        $publicUntil = Carbon::now()->addWeek()->startOfSecond()->utc();

        // Act
        $response = $this->postJson(route('api.v1.project-share-links.store', [$data->organization->getKey(), $project->getKey()]), [
            'name' => 'ANDO client team',
            'public_until' => $publicUntil->format('Y-m-d\TH:i:s\Z'),
        ]);

        // Assert
        $response->assertCreated();
        $shareLink = ProjectShareLink::query()->sole();
        $this->assertSame('ANDO client team', $shareLink->name);
        $this->assertSame($project->getKey(), $shareLink->project_id);
        $this->assertSame($data->organization->getKey(), $shareLink->organization_id);
        $this->assertSame(40, strlen($shareLink->share_secret));
        $this->assertTrue($publicUntil->equalTo($shareLink->public_until));
        $response->assertJsonPath('data.shareable_link', route('shared-project-hours').'#'.$shareLink->share_secret);
        $response->assertJsonPath('data.is_expired', false);
    }

    public function test_store_fails_with_expiry_in_the_past(): void
    {
        // Arrange
        $data = $this->createUserWithPermission(['projects:update']);
        $project = Project::factory()->forOrganization($data->organization)->create();
        Passport::actingAs($data->user);

        // Act
        $response = $this->postJson(route('api.v1.project-share-links.store', [$data->organization->getKey(), $project->getKey()]), [
            'public_until' => Carbon::now()->subDay()->utc()->format('Y-m-d\TH:i:s\Z'),
        ]);

        // Assert
        $response->assertUnprocessable();
        $this->assertDatabaseCount(ProjectShareLink::class, 0);
    }

    public function test_store_fails_without_permission(): void
    {
        // Arrange
        $data = $this->createUserWithPermission(['projects:view']);
        $project = Project::factory()->forOrganization($data->organization)->create();
        Passport::actingAs($data->user);

        // Act
        $response = $this->postJson(route('api.v1.project-share-links.store', [$data->organization->getKey(), $project->getKey()]), []);

        // Assert
        $response->assertForbidden();
        $this->assertDatabaseCount(ProjectShareLink::class, 0);
    }

    public function test_destroy_revokes_share_link(): void
    {
        // Arrange
        $data = $this->createUserWithPermission(['projects:update']);
        $project = Project::factory()->forOrganization($data->organization)->create();
        $shareLink = ProjectShareLink::factory()->forProject($project)->create();
        Passport::actingAs($data->user);

        // Act
        $response = $this->deleteJson(route('api.v1.project-share-links.destroy', [$data->organization->getKey(), $project->getKey(), $shareLink->getKey()]));

        // Assert
        $response->assertNoContent();
        $this->assertModelMissing($shareLink);
    }

    public function test_destroy_fails_if_share_link_belongs_to_other_project(): void
    {
        // Arrange
        $data = $this->createUserWithPermission(['projects:update']);
        $project = Project::factory()->forOrganization($data->organization)->create();
        $otherProject = Project::factory()->forOrganization($data->organization)->create();
        $shareLink = ProjectShareLink::factory()->forProject($otherProject)->create();
        Passport::actingAs($data->user);

        // Act
        $response = $this->deleteJson(route('api.v1.project-share-links.destroy', [$data->organization->getKey(), $project->getKey(), $shareLink->getKey()]));

        // Assert
        $response->assertForbidden();
        $this->assertModelExists($shareLink);
    }
}
