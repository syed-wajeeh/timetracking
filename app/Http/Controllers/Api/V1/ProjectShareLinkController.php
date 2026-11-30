<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\ProjectShareLink\ProjectShareLinkStoreRequest;
use App\Http\Resources\V1\ProjectShareLink\ProjectShareLinkResource;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectShareLink;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectShareLinkController extends Controller
{
    protected function checkPermission(Organization $organization, string $permission, ?Project $project = null, ?ProjectShareLink $shareLink = null): void
    {
        parent::checkPermission($organization, $permission);
        if ($project !== null && $project->organization_id !== $organization->id) {
            throw new AuthorizationException('Project does not belong to organization');
        }
        if ($shareLink !== null && $project !== null && $shareLink->project_id !== $project->id) {
            throw new AuthorizationException('Share link does not belong to project');
        }
    }

    /**
     * Get share links of a project
     *
     * Public, read-only links that show the project's hour log (entries and hour totals, no amounts).
     *
     * @throws AuthorizationException
     *
     * @operationId getProjectShareLinks
     */
    public function index(Organization $organization, Project $project): AnonymousResourceCollection
    {
        $this->checkPermission($organization, 'projects:update', $project);

        $shareLinks = ProjectShareLink::query()
            ->whereBelongsTo($project, 'project')
            ->orderBy('created_at', 'desc')
            ->get();

        return ProjectShareLinkResource::collection($shareLinks);
    }

    /**
     * Create share link for a project
     *
     * @throws AuthorizationException
     *
     * @operationId createProjectShareLink
     */
    public function store(Organization $organization, Project $project, ProjectShareLinkStoreRequest $request): ProjectShareLinkResource
    {
        $this->checkPermission($organization, 'projects:update', $project);

        $shareLink = new ProjectShareLink;
        $shareLink->name = $request->input('name');
        $shareLink->share_secret = ProjectShareLink::generateSecret();
        $shareLink->public_until = $request->getPublicUntil();
        $shareLink->project()->associate($project);
        $shareLink->organization()->associate($organization);
        $shareLink->save();

        return new ProjectShareLinkResource($shareLink);
    }

    /**
     * Revoke share link of a project
     *
     * @throws AuthorizationException
     *
     * @operationId deleteProjectShareLink
     */
    public function destroy(Organization $organization, Project $project, ProjectShareLink $shareLink): JsonResponse
    {
        $this->checkPermission($organization, 'projects:update', $project, $shareLink);

        $shareLink->delete();

        return response()->json(null, 204);
    }
}
