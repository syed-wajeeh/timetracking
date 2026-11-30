<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuids;
use Database\Factories\ProjectShareLinkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Public, read-only link to the hour log of a single project.
 *
 * @property string $id
 * @property string|null $name
 * @property string $share_secret
 * @property Carbon|null $public_until
 * @property string $project_id
 * @property string $organization_id
 * @property-read Project $project
 * @property-read Organization $organization
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static ProjectShareLinkFactory factory()
 */
class ProjectShareLink extends Model
{
    /** @use HasFactory<ProjectShareLinkFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'public_until' => 'datetime',
    ];

    public static function generateSecret(): string
    {
        return Str::random(40);
    }

    public function getShareableLink(): string
    {
        return route('shared-project-hours').'#'.$this->share_secret;
    }

    /**
     * Links that have not expired yet.
     *
     * @param  Builder<ProjectShareLink>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where(function (Builder $builder): void {
            $builder->whereNull('public_until')
                ->orWhere('public_until', '>', now());
        });
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }
}
