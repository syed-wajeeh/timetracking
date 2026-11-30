<?php

declare(strict_types=1);

namespace App\Http\Resources\V1\ProjectShareLink;

use App\Http\Resources\V1\BaseResource;
use App\Models\ProjectShareLink;
use Illuminate\Http\Request;

/**
 * @property ProjectShareLink $resource
 */
class ProjectShareLinkResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, string|bool|null>
     */
    public function toArray(Request $request): array
    {
        return [
            /** ID of the share link */
            'id' => $this->resource->id,
            /** Optional label, e.g. who the link was shared with */
            'name' => $this->resource->name,
            /** ID of the shared project */
            'project_id' => $this->resource->project_id,
            /** Public, read-only link to the project's hour log */
            'shareable_link' => $this->resource->getShareableLink(),
            /** @var string|null $public_until Date until the link works, null if it never expires */
            'public_until' => $this->formatDateTime($this->resource->public_until),
            /** @var bool $is_expired Whether the link has expired */
            'is_expired' => $this->resource->public_until !== null && $this->resource->public_until->isPast(),
            /** @var string|null $created_at Date when the link was created */
            'created_at' => $this->formatDateTime($this->resource->created_at),
            /** @var string|null $updated_at Date when the link was last updated */
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
        ];
    }
}
