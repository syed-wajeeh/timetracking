<?php

declare(strict_types=1);

namespace Tests\Unit\Endpoint\Api\V1\Public;

use App\Http\Controllers\Api\V1\Public\ProjectHoursController;
use App\Models\Member;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectShareLink;
use App\Models\Tag;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\UsesClass;
use Tests\Unit\Endpoint\Api\V1\ApiEndpointTestAbstract;

#[UsesClass(ProjectHoursController::class)]
class PublicProjectHoursEndpointTest extends ApiEndpointTestAbstract
{
    /**
     * @return array<string, string>
     */
    private function period(): array
    {
        return [
            'start' => '2026-11-01T00:00:00Z',
            'end' => '2026-11-30T23:59:59Z',
        ];
    }

    public function test_fails_with_not_found_without_secret(): void
    {
        ProjectShareLink::factory()->create();

        $response = $this->getJson(route('api.v1.public.project-hours.show', $this->period()));

        $response->assertNotFound();
    }

    public function test_fails_with_not_found_with_wrong_secret(): void
    {
        ProjectShareLink::factory()->create();

        $response = $this->getJson(route('api.v1.public.project-hours.show', $this->period()), [
            'X-Api-Key' => 'wrong-secret',
        ]);

        $response->assertNotFound();
    }

    public function test_fails_with_not_found_if_link_is_expired(): void
    {
        $shareLink = ProjectShareLink::factory()->expired()->create();

        $response = $this->getJson(route('api.v1.public.project-hours.show', $this->period()), [
            'X-Api-Key' => $shareLink->share_secret,
        ]);

        $response->assertNotFound();
    }

    public function test_fails_with_validation_error_without_period(): void
    {
        $shareLink = ProjectShareLink::factory()->create();

        $response = $this->getJson(route('api.v1.public.project-hours.show'), [
            'X-Api-Key' => $shareLink->share_secret,
        ]);

        $response->assertUnprocessable();
    }

    public function test_returns_entries_and_totals_of_the_shared_project_only(): void
    {
        // Arrange
        $organization = Organization::factory()->create();
        $user = User::factory()->create(['name' => 'Jane Doe']);
        $member = Member::factory()->forUser($user)->forOrganization($organization)->create();
        $project = Project::factory()->forOrganization($organization)->create(['name' => 'ANDO']);
        $otherProject = Project::factory()->forOrganization($organization)->create();
        $tag = Tag::factory()->forOrganization($organization)->create(['name' => 'Meeting']);
        $shareLink = ProjectShareLink::factory()->forProject($project)->create();
        $start = Carbon::parse('2026-11-10T10:00:00Z');

        TimeEntry::factory()->forMember($member)->forProject($project)->billable()
            ->startWithDuration($start, 3600)->create(['description' => 'Billable work', 'tags' => [$tag->getKey()]]);
        TimeEntry::factory()->forMember($member)->forProject($project)->notBillable()
            ->startWithDuration($start->copy()->addHours(2), 1800)->create(['description' => 'Internal sync']);
        // Not part of the result: other project, outside of period, running, break
        TimeEntry::factory()->forMember($member)->forProject($otherProject)->startWithDuration($start, 7200)->create();
        TimeEntry::factory()->forMember($member)->forProject($project)->startWithDuration(Carbon::parse('2026-10-10T10:00:00Z'), 7200)->create();
        TimeEntry::factory()->forMember($member)->forProject($project)->active()->create(['start' => $start]);
        TimeEntry::factory()->forMember($member)->forProject($project)->isBreak()->startWithDuration($start, 600)->create();

        // Act
        $response = $this->getJson(route('api.v1.public.project-hours.show', $this->period()), [
            'X-Api-Key' => $shareLink->share_secret,
        ]);

        // Assert
        $response->assertOk();
        $response->assertJsonPath('data.project.name', 'ANDO');
        $response->assertJsonPath('data.totals.seconds', 5400);
        $response->assertJsonPath('data.totals.billable_seconds', 3600);
        $response->assertJsonPath('data.totals.non_billable_seconds', 1800);
        $response->assertJsonPath('data.total_entries', 2);
        $response->assertJsonCount(2, 'data.entries');
        // Newest first
        $response->assertJsonPath('data.entries.0.description', 'Internal sync');
        $response->assertJsonPath('data.entries.0.billable', false);
        $response->assertJsonPath('data.entries.1.description', 'Billable work');
        $response->assertJsonPath('data.entries.1.member', 'Jane Doe');
        $response->assertJsonPath('data.entries.1.tags', ['Meeting']);
        $response->assertJsonPath('data.entries.1.seconds', 3600);
    }

    public function test_does_not_expose_ids_rates_or_amounts(): void
    {
        // Arrange
        $organization = Organization::factory()->create();
        $member = Member::factory()->forOrganization($organization)->create();
        $project = Project::factory()->forOrganization($organization)->create(['billable_rate' => 10000]);
        $shareLink = ProjectShareLink::factory()->forProject($project)->create();
        TimeEntry::factory()->forMember($member)->forProject($project)->billable()->billableRate(10000)
            ->startWithDuration(Carbon::parse('2026-11-10T10:00:00Z'), 3600)->create();

        // Act
        $response = $this->getJson(route('api.v1.public.project-hours.show', $this->period()), [
            'X-Api-Key' => $shareLink->share_secret,
        ]);

        // Assert
        $response->assertOk();
        $json = $response->getContent();
        $this->assertIsString($json);
        foreach (['billable_rate', 'cost', 'member_id', 'project_id', 'user_id', 'organization_id', $project->getKey(), $member->getKey(), $shareLink->share_secret] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $json);
        }
    }

    public function test_paginates_entries_but_totals_cover_whole_period(): void
    {
        // Arrange
        $organization = Organization::factory()->create();
        $member = Member::factory()->forOrganization($organization)->create();
        $project = Project::factory()->forOrganization($organization)->create();
        $shareLink = ProjectShareLink::factory()->forProject($project)->create();
        for ($i = 0; $i < 5; $i++) {
            TimeEntry::factory()->forMember($member)->forProject($project)
                ->startWithDuration(Carbon::parse('2026-11-10T10:00:00Z')->addHours($i), 600)->create();
        }

        // Act
        $response = $this->getJson(route('api.v1.public.project-hours.show', [...$this->period(), 'limit' => 2, 'offset' => 4]), [
            'X-Api-Key' => $shareLink->share_secret,
        ]);

        // Assert
        $response->assertOk();
        $response->assertJsonCount(1, 'data.entries');
        $response->assertJsonPath('data.total_entries', 5);
        $response->assertJsonPath('data.totals.seconds', 3000);
    }
}
